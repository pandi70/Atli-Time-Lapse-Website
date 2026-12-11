<?php

namespace App\Http\Controllers\Admin;

use App\Support\FormRules;
use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class EmailSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.email-settings.edit', [
            'settings' => CompanySetting::current(),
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
}
