<?php

namespace App\Http\Controllers\Admin;

use App\Support\FormRules;
use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\CrmSetting;
use App\Models\LeadEmail;
use App\Services\Crm\InboundMailbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class EmailSettingController extends Controller
{
    public function edit(): View
    {
        $crm = CrmSetting::current();

        return view('admin.email-settings.edit', [
            'settings' => CompanySetting::current(),
            'inbound' => $crm,
            'inboundSource' => $crm->inboundMailbox()['source'] ?? (filled($crm->imap_host) ? 'paused' : 'off'),
            'quotesEmail' => $crm->quotesEmail(),
            'unmatchedCount' => LeadEmail::unmatched()->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mail_mailer' => ['nullable', 'string', 'in:smtp,log'],
            'mail_host' => ['nullable', 'required_if:mail_mailer,smtp', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'mail_port' => ['nullable', 'required_if:mail_mailer,smtp', 'integer', 'between:1,65535'],
            'mail_encryption' => ['nullable', 'string', 'in:tls,ssl,'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => [...FormRules::email(required: false), 'required_if:mail_mailer,smtp'],
            'mail_from_name' => ['nullable', 'string', 'min:2', 'max:100'],
        ], FormRules::messages() + [
            'mail_host.regex' => 'The SMTP host may only contain letters, digits, dots and hyphens (e.g. smtp.gmail.com).',
            'mail_host.required_if' => 'The SMTP host is required when the mailer is SMTP.',
            'mail_port.required_if' => 'The SMTP port is required when the mailer is SMTP.',
            'mail_from_address.required_if' => 'The from address is required when the mailer is SMTP.',
        ]);

        if (blank($data['mail_password'])) {
            unset($data['mail_password']);
        }

        CompanySetting::current()->update($data);

        return redirect()->route('admin.email-settings.edit')->with('status', 'Settings saved.');
    }

    public function sendTest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipient' => FormRules::email(),
        ]);

        try {
            Mail::raw(
                'This is a test email from your '.CompanySetting::current()->company_name.' admin panel. If you received this, your email settings are working.',
                fn ($message) => $message->to($data['recipient'])->subject('Test email'),
            );

            return redirect()->route('admin.email-settings.edit')->with('status', 'Test email sent.');
        } catch (\Throwable $exception) {
            return redirect()->route('admin.email-settings.edit')->with('error', 'Failed to send test email: '.$exception->getMessage());
        }
    }

    /** Two-way sync: the shared mailbox the CRM reads customer replies from (FR-7.2). */
    public function updateInbound(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'imap_host' => ['nullable', 'required_if:imap_enabled,1', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'imap_port' => ['nullable', 'required_with:imap_host', 'integer', 'between:1,65535'],
            'imap_encryption' => ['nullable', 'in:ssl,tls,'],
            'imap_username' => ['nullable', 'required_with:imap_host', 'string', 'max:255'],
            'imap_password' => ['nullable', 'string', 'max:255'],
            'imap_folder' => ['nullable', 'string', 'max:100'],
            'imap_enabled' => ['nullable', 'boolean'],
        ], [
            'imap_host.regex' => 'The IMAP host may only contain letters, digits, dots and hyphens (e.g. imap.zoho.in).',
            'imap_host.required_if' => 'Enter the IMAP host to turn sync on.',
            'imap_port.required_with' => 'Enter the IMAP port (usually 993).',
            'imap_username.required_with' => 'Enter the mailbox username (usually the full email address).',
        ]);

        $crm = CrmSetting::current();
        $data['imap_enabled'] = $request->boolean('imap_enabled');
        $data['imap_folder'] = ($data['imap_folder'] ?? null) ?: 'INBOX';
        if (blank($data['imap_password'] ?? null)) {
            unset($data['imap_password']); // keep the saved one
        }
        if ($data['imap_enabled'] && blank($data['imap_password'] ?? $crm->imap_password)) {
            return back()->withInput()->withErrors(['imap_password' => 'Enter the mailbox password (or app password) to turn sync on.']);
        }

        $crm->update($data);

        return redirect()->route('admin.email-settings.edit', ['#inbound'])->with('status', 'Inbound email settings saved.');
    }

    /** Sign in to the saved mailbox and open the folder, without importing anything. */
    public function testInbound(InboundMailbox $mailbox): RedirectResponse
    {
        $crm = CrmSetting::current();
        $config = $crm->inboundMailbox() ?? (filled($crm->imap_host) ? [
            'host' => $crm->imap_host, 'port' => (int) ($crm->imap_port ?: 993), 'encryption' => (string) $crm->imap_encryption,
            'username' => $crm->imap_username, 'password' => $crm->imap_password, 'folder' => $crm->imap_folder ?: 'INBOX',
        ] : null);
        $back = redirect()->route('admin.email-settings.edit', ['#inbound']);
        if ($config === null) {
            return $back->with('error', 'Save the mailbox details first.');
        }

        try {
            $result = $mailbox->test($config);

            return $back->with('status', "Connected to {$config['host']}. Folder {$result['folder']} has {$result['unseen']} unread email(s) waiting.");
        } catch (\Throwable $e) {
            return $back->with('error', 'Could not connect to the mailbox: '.$e->getMessage());
        }
    }

    /** Run the 5-minute sync now. */
    public function fetchInbound(InboundMailbox $mailbox): RedirectResponse
    {
        $back = redirect()->route('admin.email-settings.edit', ['#inbound']);
        if (CrmSetting::current()->inboundMailbox() === null) {
            return $back->with('error', 'Inbound email sync is off. Save the mailbox details and tick "Sync this mailbox" first.');
        }

        try {
            $r = $mailbox->fetch();

            return $back->with('status', "Imported {$r['stored']} new email(s): {$r['matched']} matched to leads, ".($r['stored'] - $r['matched']).' in Unmatched Email.');
        } catch (\Throwable $e) {
            return $back->with('error', 'Could not read the mailbox: '.$e->getMessage());
        }
    }
}
