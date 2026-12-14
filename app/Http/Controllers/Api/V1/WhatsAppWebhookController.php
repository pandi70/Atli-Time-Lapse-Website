<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Crm\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** SRS §5.7: Meta WhatsApp Cloud API webhook (verification handshake + signed event delivery). */
class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $token = config('whatsapp.verify_token');
        if ($request->query('hub_mode') === 'subscribe' && filled($token) && hash_equals((string) $token, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']);
        }

        return response('Forbidden', 403);
    }

    public function receive(Request $request, WhatsAppService $whatsapp): JsonResponse
    {
        if (! $whatsapp->validSignature($request->getContent(), $request->header('X-Hub-Signature-256'))) {
            return response()->json(['error' => 'invalid_signature'], 401);
        }

        $whatsapp->handleWebhook($request->json()->all());

        return response()->json(['ok' => true]);
    }
}
