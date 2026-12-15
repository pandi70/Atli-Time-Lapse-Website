<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Crm\InboundMailProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Inbound-parse webhook (FR-7.2): an email provider (SES/Postmark/SendGrid via a small
 * adapter, or any relay) POSTs the parsed message here. Secured by a shared token.
 */
class InboundEmailController extends Controller
{
    public function __invoke(Request $request, InboundMailProcessor $processor): JsonResponse
    {
        $token = (string) config('crm.api.inbound_token');
        $given = (string) ($request->header('X-Inbound-Token') ?? $request->query('token'));
        if ($token === '' || ! hash_equals($token, $given)) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $data = $request->validate([
            'message_id' => ['nullable', 'string', 'max:250'],
            'in_reply_to' => ['nullable', 'string', 'max:250'],
            'references' => ['nullable'],
            'from_email' => ['required', 'string', 'max:150'],
            'from_name' => ['nullable', 'string', 'max:150'],
            'to' => ['nullable', 'array'],
            'cc' => ['nullable', 'array'],
            'subject' => ['nullable', 'string', 'max:1000'],
            'text' => ['nullable', 'string'],
            'html' => ['nullable', 'string'],
            'headers' => ['nullable', 'array'],
            'attachments' => ['nullable', 'array', 'max:20'],
            'attachments.*.name' => ['required', 'string', 'max:200'],
            'attachments.*.content_base64' => ['required', 'string'],
            'attachments.*.mime' => ['nullable', 'string', 'max:100'],
        ]);

        $data['attachments'] = array_map(fn ($a) => [
            'name' => $a['name'], 'mime' => $a['mime'] ?? null, 'content' => base64_decode($a['content_base64'], true) ?: null,
        ], $data['attachments'] ?? []);

        $email = $processor->process($data);

        return response()->json([
            'status' => $email ? 'stored' : 'duplicate',
            'lead_ref' => $email?->lead?->reference,
            'matched_by' => $email?->matched_by,
        ], $email ? 201 : 200);
    }
}
