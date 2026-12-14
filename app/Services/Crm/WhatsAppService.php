<?php

namespace App\Services\Crm;

use App\Jobs\SendWhatsAppMessage;
use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use App\Models\WhatsappMessage;
use App\Support\Crm\India;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * SRS §5.7 (optional module): Meta WhatsApp Cloud API. Sends approved template notifications
 * (RFQ acknowledgement, quote PDF, PO / payment reminders), free-text replies inside the 24-hour
 * customer-service window, and ingests customer replies and delivery receipts into the lead timeline.
 */
class WhatsAppService
{
    public function enabled(): bool
    {
        return config('whatsapp.enabled') && filled(config('whatsapp.phone_number_id')) && filled(config('whatsapp.access_token'));
    }

    /** 10-digit Indian mobile → WhatsApp id (91XXXXXXXXXX). */
    public static function waId(?string $mobile): ?string
    {
        $ten = India::normalizeMobile($mobile);

        return $ten ? '91'.$ten : null;
    }

    /** Customer messaged us in the last 24 h, so free text is allowed (Meta policy). */
    public function windowOpen(Lead $lead): bool
    {
        return $lead->last_whatsapp_in_at && $lead->last_whatsapp_in_at->gt(now()->subDay());
    }

    /**
     * Queue an approved template. Returns null when the module is off or the lead has no valid mobile.
     *
     * @param  array<int, string>  $params  body {{1}}, {{2}}, …
     * @param  array{disk: string, path: string, name: string}|null  $document  header document (quote PDF)
     */
    public function sendTemplate(Lead $lead, string $key, array $params, ?array $document = null, ?Model $related = null, ?User $user = null): ?WhatsappMessage
    {
        $template = config("whatsapp.templates.$key");
        $waId = self::waId($lead->mobile);
        if (! $this->enabled() || ! $template || ! $waId) {
            return null;
        }
        if ($template['header'] === 'document' && ! $document) {
            throw ValidationException::withMessages(['whatsapp' => 'The '.$template['label'].' template needs a PDF document.']);
        }

        $body = $template['label'].': '.implode(' | ', array_map('strval', $params));

        return $this->queue($lead, $waId, [
            'kind' => 'template',
            'template' => $template['name'],
            'body' => $body,
            'context' => $key,
            'payload' => ['params' => array_values(array_map(fn ($p) => Str::limit((string) $p, 1000, ''), $params))],
            'media_name' => $document['name'] ?? null,
            'media_path' => $document ? $document['disk'].':'.$document['path'] : null,
        ], $related, $user, 'WhatsApp '.$template['label'].' sent');
    }

    /** Free-text reply (only inside the 24-hour window opened by the customer's last message). */
    public function sendText(Lead $lead, string $text, User $user): WhatsappMessage
    {
        $waId = self::waId($lead->mobile);
        if (! $this->enabled()) {
            throw ValidationException::withMessages(['whatsapp' => 'WhatsApp Business API is not configured.']);
        }
        if (! $waId) {
            throw ValidationException::withMessages(['whatsapp' => 'This lead has no valid Indian mobile number.']);
        }
        if (! $this->windowOpen($lead)) {
            throw ValidationException::withMessages(['whatsapp' => 'Free-text messages are only allowed within 24 hours of the customer\'s last WhatsApp message. Send an approved template instead.']);
        }

        return $this->queue($lead, $waId, ['kind' => 'text', 'body' => $text, 'context' => 'manual'], null, $user, 'WhatsApp message sent');
    }

    private function queue(Lead $lead, string $waId, array $attributes, ?Model $related, ?User $user, string $activity): WhatsappMessage
    {
        $message = WhatsappMessage::create($attributes + [
            'lead_id' => $lead->id,
            'direction' => 'out',
            'wa_id' => $waId,
            'status' => 'queued',
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'user_id' => $user?->id ?? auth()->id(),
            'assigned_user_id' => $lead->assigned_user_id,
            'distributor_id' => $lead->distributor_id,
            'territory_state_id' => $lead->territory_state_id,
        ]);

        LeadActivity::create([
            'lead_id' => $lead->id, 'user_id' => $message->user_id, 'type' => 'whatsapp',
            'outcome' => $activity, 'body' => $attributes['kind'] === 'text' ? $attributes['body'] : null,
            'meta' => ['whatsapp_message_id' => $message->id],
        ]);

        SendWhatsAppMessage::dispatch($message)->afterCommit();

        return $message;
    }

    /** Called by the queued job: upload any document, then post the message to Meta. */
    public function deliver(WhatsappMessage $message): void
    {
        if ($message->status !== 'queued') {
            return;
        }

        try {
            $payload = ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $message->wa_id];

            if ($message->kind === 'text') {
                $payload += ['type' => 'text', 'text' => ['preview_url' => false, 'body' => $message->body]];
            } else {
                $template = collect(config('whatsapp.templates'))->firstWhere('name', $message->template)
                    ?? throw new \RuntimeException('Unknown template '.$message->template);
                $components = [];
                if ($message->media_path) {
                    [$disk, $path] = explode(':', $message->media_path, 2);
                    $components[] = ['type' => 'header', 'parameters' => [[
                        'type' => 'document',
                        'document' => ['id' => $this->uploadMedia($disk, $path, $message->media_name), 'filename' => $message->media_name],
                    ]]];
                }
                $params = $message->payload['params'] ?? [];
                if ($params) {
                    $components[] = ['type' => 'body', 'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => $p], $params)];
                }
                $payload += ['type' => 'template', 'template' => [
                    'name' => $message->template, 'language' => ['code' => $template['language']], 'components' => $components,
                ]];
            }

            $response = $this->client()->post($this->url('messages'), $payload);
            if ($response->failed()) {
                throw new \RuntimeException($response->json('error.message') ?? ('HTTP '.$response->status()));
            }

            $message->forceFill(['wamid' => $response->json('messages.0.id'), 'status' => 'sent', 'sent_at' => now(), 'error' => null])->save();
        } catch (\Throwable $e) {
            // Write through the query builder: the model may hold unsaved (failing) attributes.
            WhatsappMessage::whereKey($message->id)->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 1000), 'updated_at' => now()]);
            $message->refresh();
            Log::warning('WhatsApp send failed', ['message' => $message->id, 'error' => $e->getMessage()]);
        }
    }

    private function uploadMedia(string $disk, string $path, ?string $name): string
    {
        $storage = Storage::disk($disk);
        if (! $storage->exists($path)) {
            throw new \RuntimeException('Document '.$path.' is missing.');
        }

        $response = $this->client()->asMultipart()
            ->attach('file', $storage->get($path), $name ?: basename($path), ['Content-Type' => 'application/pdf'])
            ->post($this->url('media'), ['messaging_product' => 'whatsapp', 'type' => 'application/pdf']);
        if ($response->failed() || ! $response->json('id')) {
            throw new \RuntimeException('Media upload failed: '.($response->json('error.message') ?? 'HTTP '.$response->status()));
        }

        return $response->json('id');
    }

    /** Webhook signature (X-Hub-Signature-256 = sha256 HMAC of the raw body with the app secret). */
    public function validSignature(string $raw, ?string $header): bool
    {
        $secret = config('whatsapp.app_secret');
        if (blank($secret) || blank($header)) {
            return false;
        }

        return hash_equals('sha256='.hash_hmac('sha256', $raw, $secret), $header);
    }

    /** Inbound messages → lead timeline; statuses → delivery receipts. */
    public function handleWebhook(array $payload): void
    {
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                $names = collect($value['contacts'] ?? [])->mapWithKeys(fn ($c) => [$c['wa_id'] ?? '' => $c['profile']['name'] ?? null]);

                foreach ($value['messages'] ?? [] as $msg) {
                    $this->receive($msg, $names[$msg['from'] ?? ''] ?? null);
                }
                foreach ($value['statuses'] ?? [] as $status) {
                    $this->receipt($status);
                }
            }
        }
    }

    private function receive(array $msg, ?string $profileName): void
    {
        $wamid = $msg['id'] ?? null;
        $from = preg_replace('/\D+/', '', (string) ($msg['from'] ?? ''));
        if (! $wamid || ! $from || WhatsappMessage::where('wamid', $wamid)->exists()) {
            return; // Meta retries webhooks: ignore duplicates.
        }

        $type = $msg['type'] ?? 'other';
        $body = match ($type) {
            'text' => $msg['text']['body'] ?? '',
            'button' => $msg['button']['text'] ?? '',
            'interactive' => $msg['interactive']['button_reply']['title'] ?? $msg['interactive']['list_reply']['title'] ?? '',
            'image', 'video', 'document' => trim('['.$type.'] '.($msg[$type]['caption'] ?? $msg[$type]['filename'] ?? '')),
            default => '['.$type.']',
        };

        $lead = $this->matchLead($from);
        $message = WhatsappMessage::create([
            'lead_id' => $lead?->id,
            'direction' => 'in',
            'wa_id' => $from,
            'wamid' => $wamid,
            'kind' => in_array($type, ['text', 'document', 'image', 'audio', 'video'], true) ? $type : 'other',
            'body' => Str::limit($body, 4000, ''),
            'payload' => ['profile_name' => $profileName, 'type' => $type, 'media_id' => $msg[$type]['id'] ?? null],
            'status' => 'received',
            'assigned_user_id' => $lead?->assigned_user_id,
            'distributor_id' => $lead?->distributor_id,
            'territory_state_id' => $lead?->territory_state_id,
        ]);

        if ($lead) {
            $this->attach($message, $lead);
        }
    }

    /** Link an inbound message to a lead (automatically, or from the unmatched inbox). */
    public function attach(WhatsappMessage $message, Lead $lead, ?User $by = null): void
    {
        $message->forceFill([
            'lead_id' => $lead->id, 'assigned_user_id' => $lead->assigned_user_id,
            'distributor_id' => $lead->distributor_id, 'territory_state_id' => $lead->territory_state_id,
        ])->save();

        LeadActivity::create([
            'lead_id' => $lead->id, 'user_id' => $by?->id, 'type' => 'whatsapp',
            'outcome' => 'WhatsApp reply from customer'.(($n = $message->payload['profile_name'] ?? null) ? ' ('.$n.')' : ''),
            'body' => $message->body,
            'meta' => ['whatsapp_message_id' => $message->id],
        ]);
        $lead->forceFill([
            'last_whatsapp_in_at' => max($message->created_at, $lead->last_whatsapp_in_at ?? $message->created_at),
            'unread_reply_at' => $lead->unread_reply_at ?? now(),
            'last_activity_at' => now(),
        ])->save();

        if ($by) {
            AuditLog::record('whatsapp.linked', $message, [], ['lead' => $lead->reference]);
        }
    }

    private function receipt(array $status): void
    {
        $message = isset($status['id']) ? WhatsappMessage::where('wamid', $status['id'])->first() : null;
        if (! $message) {
            return;
        }
        $state = $status['status'] ?? null;
        $rank = ['queued' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3];
        if ($state === 'failed') {
            $message->forceFill(['status' => 'failed', 'error' => $status['errors'][0]['title'] ?? $status['errors'][0]['message'] ?? 'Failed'])->save();

            return;
        }
        if (! isset($rank[$state]) || ($rank[$message->status] ?? -1) >= $rank[$state]) {
            return; // receipts can arrive out of order; never step backwards
        }
        $message->forceFill(array_filter([
            'status' => $state,
            'delivered_at' => in_array($state, ['delivered', 'read'], true) ? ($message->delivered_at ?? now()) : null,
            'read_at' => $state === 'read' ? now() : null,
        ]))->save();
    }

    /** Newest open lead with this mobile, else the newest lead at all. */
    private function matchLead(string $waId): ?Lead
    {
        $ten = India::normalizeMobile($waId);
        if (! $ten) {
            return null;
        }
        $leads = Lead::where('mobile', $ten)->latest('id')->limit(20)->get();

        return $leads->first(fn (Lead $l) => ! $l->isClosed()) ?? $leads->first();
    }

    private function client(): PendingRequest
    {
        return Http::withToken((string) config('whatsapp.access_token'))->acceptJson()->timeout(30);
    }

    private function url(string $endpoint): string
    {
        return rtrim(config('whatsapp.base_url'), '/').'/'.config('whatsapp.api_version').'/'.config('whatsapp.phone_number_id').'/'.$endpoint;
    }
}
