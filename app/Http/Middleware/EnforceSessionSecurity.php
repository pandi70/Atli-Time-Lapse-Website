<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idle session timeout (SRS §6 "Authentication & Hardening") and immediate sign-out of
 * deactivated users. The timeout is config('crm.security.idle_minutes'); 0 turns it off.
 */
class EnforceSessionSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $idle = (int) config('crm.security.idle_minutes');
        $last = (int) $request->session()->get('last_activity_at', now()->timestamp);

        $reason = match (true) {
            $user->is_active === false => 'This account has been deactivated. Contact the Central Admin.',
            $idle > 0 && now()->timestamp - $last > $idle * 60 => "You were signed out after {$idle} minutes of inactivity. Please sign in again.",
            default => null,
        };

        if ($reason) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => $reason], 401)
                : redirect()->route('admin.login')->withErrors(['email' => $reason]);
        }

        $request->session()->put('last_activity_at', now()->timestamp);

        return $next($request);
    }
}
