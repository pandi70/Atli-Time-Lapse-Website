<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Appendix A.1: X-API-Key + X-Signature = HMAC-SHA256(X-Timestamp . '.' . raw_body, secret),
 * with ±300 s replay protection on X-Timestamp.
 */
class VerifyCrmSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('crm.api.key');
        $secret = (string) config('crm.api.secret');
        if ($key === '' || $secret === '') {
            return $this->deny('The CRM API is not configured.', 503);
        }

        if (! hash_equals($key, (string) $request->header('X-API-Key'))) {
            return $this->deny('Invalid API key.');
        }

        $timestamp = (string) $request->header('X-Timestamp');
        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > config('crm.api.timestamp_tolerance', 300)) {
            return $this->deny('Request timestamp is missing or outside the allowed window.');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        $given = strtolower((string) $request->header('X-Signature'));
        if (str_starts_with($given, 'sha256=')) {
            $given = substr($given, 7);
        }
        if (! hash_equals($expected, $given)) {
            AuditLog::record('security.api_signature_invalid', null, [], ['path' => $request->path()]);

            return $this->deny('Invalid signature.');
        }

        return $next($request);
    }

    private function deny(string $message, int $status = 401): Response
    {
        return response()->json(['status' => 'unauthorized', 'message' => $message], $status);
    }
}
