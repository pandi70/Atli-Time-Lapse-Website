<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** How long the "enter your 6-digit code" step stays valid after the password check. */
    private const CHALLENGE_MINUTES = 5;

    public function showLogin(): View
    {
        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (! Auth::validate($credentials)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Those credentials don\'t match our records.']);
        }

        /** @var User $user */
        $user = Auth::getLastAttempted();
        if ($user->is_active === false) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This account has been deactivated. Contact the Central Admin.']);
        }

        // Optional TOTP 2FA: the password alone does not sign in; the code step must follow.
        if ($user->hasTwoFactor()) {
            $request->session()->put('login.2fa', [
                'id' => $user->id,
                'remember' => $request->boolean('remember'),
                'expires' => now()->addMinutes(self::CHALLENGE_MINUTES)->timestamp,
            ]);

            return redirect()->route('admin.two-factor.challenge');
        }

        return $this->completeLogin($request, $user, $request->boolean('remember'));
    }

    public function showChallenge(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Your sign-in expired. Please enter your password again.']);
        }

        return view('admin.auth.two-factor');
    }

    public function challenge(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);

        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Your sign-in expired. Please enter your password again.']);
        }

        if (! $user->verifyTwoFactor($request->string('code'))) {
            AuditLog::record('security.2fa_failed', $user);

            return back()->withErrors(['code' => 'That code is not valid. Enter the current 6-digit code from your app, or a recovery code.']);
        }

        $remember = (bool) $request->session()->pull('login.2fa.remember');
        $request->session()->forget('login.2fa');

        return $this->completeLogin($request, $user, $remember);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('login.2fa');
        if (! is_array($pending) || ($pending['expires'] ?? 0) < now()->timestamp) {
            $request->session()->forget('login.2fa');

            return null;
        }
        $user = User::find($pending['id'] ?? null);

        return $user && $user->is_active !== false && $user->hasTwoFactor() ? $user : null;
    }

    private function completeLogin(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->timestamp);

        return redirect()->intended(route('admin.dashboard'));
    }
}
