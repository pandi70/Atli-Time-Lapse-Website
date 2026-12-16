<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\FormRules;
use App\Support\Security\Totp;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $pendingSecret = ! $user->hasTwoFactor() && filled($user->two_factor_secret) ? $user->two_factor_secret : null;

        return view('admin.profile.edit', [
            'user' => $user,
            'pendingSecret' => $pendingSecret,
            'otpUri' => $pendingSecret ? Totp::uri($pendingSecret, $user->email, config('app.name')) : null,
            'recoveryCodes' => session('recovery_codes'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => FormRules::personName(),
            'email' => [...FormRules::email(), Rule::unique('users', 'email')->ignore($user->id)],
        ], FormRules::messages());

        $user->update($data);

        return back()->with('status', 'Profile updated.');
    }

    /** How this user appears on CRM emails. Mail still goes through the shared CRM mailbox. */
    public function updateEmailIdentity(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email_sender_name' => ['nullable', 'string', 'min:2', 'max:100', 'not_regex:/[<>@"\r\n]/'],
            'email_signature' => ['nullable', 'string', 'max:1000'],
            'email_copy_me' => ['nullable', 'boolean'],
        ], [
            'email_sender_name.not_regex' => 'Use a plain name without <, >, @ or quotes, e.g. Priya Raman – ATLI India.',
        ]);

        $request->user()->update([
            'email_sender_name' => $data['email_sender_name'] ?? null,
            'email_signature' => isset($data['email_signature']) ? trim($data['email_signature']) : null,
            'email_copy_me' => $request->boolean('email_copy_me'),
        ]);

        return back()->with('status', 'Email identity saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'max:72', 'confirmed', 'different:current_password', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password changed.');
    }

    /** Step 1: create a secret to add to the authenticator app. 2FA is not on until a code is confirmed. */
    public function enableTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasTwoFactor(), 409, 'Two-factor authentication is already on.');
        $user->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_recovery_codes' => null, 'two_factor_last_counter' => null])->save();

        return back()->with('status', 'Add the key to your authenticator app, then enter the 6-digit code to finish.');
    }

    /** Step 2: prove the app works; turns 2FA on and shows the recovery codes once. */
    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();
        abort_if($user->hasTwoFactor() || blank($user->two_factor_secret), 409);

        $counter = Totp::verify($user->two_factor_secret, $request->string('code'));
        if ($counter === null) {
            return back()->withErrors(['code' => 'That code does not match. Check the time on your phone and try the newest code.']);
        }

        $codes = User::newRecoveryCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $codes, 'two_factor_last_counter' => $counter])->save();
        AuditLog::record('security.2fa_enabled', $user);

        return back()->with('status', 'Two-factor authentication is on.')->with('recovery_codes', $codes);
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $user = $request->user();
        abort_unless($user->hasTwoFactor(), 409);

        $codes = User::newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();
        AuditLog::record('security.2fa_recovery_regenerated', $user);

        return back()->with('status', 'New recovery codes created; the old ones no longer work.')->with('recovery_codes', $codes);
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $user = $request->user();
        $wasOn = $user->hasTwoFactor();
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_counter' => null])->save();
        if ($wasOn) {
            AuditLog::record('security.2fa_disabled', $user);
        }

        return back()->with('status', $wasOn ? 'Two-factor authentication is off.' : 'Two-factor setup cancelled.');
    }
}
