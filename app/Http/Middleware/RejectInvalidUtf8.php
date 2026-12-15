<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects text input that is not valid UTF-8 (e.g. a Windows-1252 dash pasted by a client)
 * with a normal validation error instead of a database error (HTTP 500). SRS §6: reject bad input.
 */
class RejectInvalidUtf8
{
    public function handle(Request $request, Closure $next): Response
    {
        $bad = $this->firstInvalid($request->query->all())
            ?? $this->firstInvalid($request->request->all())
            ?? ($request->isJson() ? $this->firstInvalid($request->json()->all()) : null);

        if ($bad !== null) {
            // Sessions are JSON-serialised: flashing the raw bytes back as "old input" would fail
            // silently and lose the error, so scrub them before the validation redirect.
            $request->query->replace($this->scrub($request->query->all()));
            $request->request->replace($this->scrub($request->request->all()));

            throw ValidationException::withMessages([
                $bad => 'This field contains characters that are not valid text. Retype it (or paste it as plain text) and try again.',
            ]);
        }

        return $next($request);
    }

    private function scrub(array $input): array
    {
        $out = [];
        foreach ($input as $key => $value) {
            $key = is_string($key) ? mb_scrub($key, 'UTF-8') : $key;
            $out[$key] = is_array($value) ? $this->scrub($value) : (is_string($value) ? mb_scrub($value, 'UTF-8') : $value);
        }

        return $out;
    }

    private function firstInvalid(array $input, string $prefix = ''): ?string
    {
        foreach ($input as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($value)) {
                if (($found = $this->firstInvalid($value, $path)) !== null) {
                    return $found;
                }
            } elseif (is_string($value) && (! mb_check_encoding($value, 'UTF-8') || ! mb_check_encoding((string) $key, 'UTF-8'))) {
                return $path;
            }
        }

        return null;
    }
}
