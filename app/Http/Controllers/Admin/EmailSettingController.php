<?php

namespace App\Http\Controllers\Admin;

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
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer'],
            'mail_encryption' => ['nullable', 'string', 'in:tls,ssl,'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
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
            'recipient' => ['required', 'email'],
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
