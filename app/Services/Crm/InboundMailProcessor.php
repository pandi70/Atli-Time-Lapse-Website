<?php

namespace App\Services\Crm;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadEmail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Two-way email sync (FR-7.2 / FR-7.3). Each inbound message is matched to a lead by:
 *   1. In-Reply-To / References against stored outbound Message-IDs
 *   2. Plus-addressed recipient token (quotes+rfq26270001@…)
 *   3. Subject token [RFQ-2627-0001] AND a sender known on that lead
 * Unmatched mail is never dropped: it lands in the Unmatched queue.
 *
 * Message array keys: message_id, in_reply_to, references, from_email, from_name, to[], cc[],
 * subject, text, html, headers (lower-case name => value), attachments[{name, content, mime}]
 */
class InboundMailProcessor
{
    public function __construct(private CrmMailer $mailer, private LeadStageService $stages) {}

    public function process(array $message): ?LeadEmail
    {
        $messageId = $this->cleanId($message['message_id'] ?? null) ?: 'inbound.'.Str::uuid().'@crm';
        if (LeadEmail::where('message_id', $messageId)->where('direction', 'in')->exists()) {
            return null; // already imported
        }

        $headers = array_change_key_case($message['headers'] ?? [], CASE_LOWER);
        $from = mb_strtolower(trim((string) ($message['from_email'] ?? '')));
        $subject = (string) ($message['subject'] ?? '');

        if ($this->isBounce($from, $headers, $subject)) {
            return $this->handleBounce($message, $messageId);
        }

        $isAutoReply = $this->isAutoReply($headers, $subject);
        [$lead, $matchedBy] = $this->match($message, $from, $subject);

        $email = LeadEmail::create([
            'lead_id' => $lead?->id,
            'direction' => 'in',
            'kind' => $isAutoReply ? 'auto_reply' : 'message',
            'message_id' => $messageId,
            'in_reply_to' => $this->cleanId($message['in_reply_to'] ?? null),
            'references' => $this->idsString($message['references'] ?? null),
            'from_email' => $from,
            'from_name' => $message['from_name'] ?? null,
            'to' => array_values((array) ($message['to'] ?? [])),
            'cc' => array_values((array) ($message['cc'] ?? [])) ?: null,
            'subject' => Str::limit($subject, 290),
            'body_html' => $message['html'] ?? null,
            'body_text' => $message['text'] ?? null,
            'attachments' => $this->storeAttachments($message['attachments'] ?? [], $lead),
            'status' => $isAutoReply ? 'auto_reply' : 'received',
            'matched_by' => $matchedBy,
            'distributor_id' => $lead?->distributor_id,
            'assigned_user_id' => $lead?->assigned_user_id,
            'territory_state_id' => $lead?->territory_state_id,
        ]);

        if ($lead) {
            $this->attachToLead($email, $lead);
        }

        return $email;
    }

    /** Link an inbound email to a lead (after matching, or from the Unmatched queue). */
    public function attachToLead(LeadEmail $email, Lead $lead, ?string $matchedBy = null): void
    {
        $email->forceFill([
            'lead_id' => $lead->id,
            'matched_by' => $matchedBy ?? $email->matched_by,
            'distributor_id' => $lead->distributor_id,
            'assigned_user_id' => $lead->assigned_user_id,
            'territory_state_id' => $lead->territory_state_id,
        ])->save();

        $isAuto = $email->status === 'auto_reply';

        LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => 'email_in',
            'outcome' => ($isAuto ? 'Auto-reply: ' : '').Str::limit((string) $email->subject, 120),
            'body' => $email->preview(400),
            'occurred_at' => $email->created_at,
            'meta' => ['lead_email_id' => $email->id, 'auto_reply' => $isAuto],
        ]);

        $updates = ['last_activity_at' => now()];
        // EC-11: auto-replies never raise the Unread Customer Reply priority.
        if (! $isAuto) {
            $updates['unread_reply_at'] = $lead->unread_reply_at ?? now();
        }
        $lead->forceFill($updates)->save();

        if (! $isAuto) {
            // A reply ends an "awaiting customer info" pause.
            $this->stages->resumeSla($lead);
        }
    }

    /** @return array{0: ?Lead, 1: ?string} */
    private function match(array $message, string $from, string $subject): array
    {
        // Layer 1: thread headers
        $ids = array_filter(array_merge(
            [$this->cleanId($message['in_reply_to'] ?? null)],
            $this->ids($message['references'] ?? null),
        ));
        if ($ids) {
            $original = LeadEmail::whereIn('message_id', $ids)->whereNotNull('lead_id')->latest('id')->first();
            if ($original) {
                return [$original->lead, 'header'];
            }
        }

        // Layer 2: plus-addressed token
        foreach (array_merge((array) ($message['to'] ?? []), (array) ($message['cc'] ?? [])) as $address) {
            if (preg_match('/\+rfq(\d{4})(\d{4,})@/i', (string) $address, $m)) {
                $lead = Lead::where('reference', 'RFQ-'.$m[1].'-'.$m[2])->first();
                if ($lead) {
                    return [$lead, 'token'];
                }
            }
        }

        // Layer 3: subject token + known sender
        if (preg_match('/\[?(RFQ-\d{4}-\d{4,})\]?/i', $subject, $m)) {
            $lead = Lead::with('account.contacts')->where('reference', strtoupper($m[1]))->first();
            if ($lead && $from && $this->senderKnown($lead, $from)) {
                return [$lead, 'subject'];
            }
        }

        return [null, null];
    }

    private function senderKnown(Lead $lead, string $from): bool
    {
        $known = collect([$lead->email])
            ->merge($lead->account?->contacts->pluck('email') ?? [])
            ->merge($lead->emails()->where('direction', 'out')->pluck('to')->flatten())
            ->filter()
            ->map(fn ($e) => mb_strtolower($e));

        return $known->contains($from);
    }

    /** EC-11: Auto-Submitted / X-Autoreply / Precedence headers and OOO subjects. */
    private function isAutoReply(array $headers, string $subject): bool
    {
        $autoSubmitted = strtolower(trim((string) ($headers['auto-submitted'] ?? 'no')));
        if ($autoSubmitted !== '' && $autoSubmitted !== 'no') {
            return true;
        }
        if (isset($headers['x-autoreply']) || isset($headers['x-autorespond']) || isset($headers['x-auto-response-suppress'])) {
            return true;
        }
        if (in_array(strtolower(trim((string) ($headers['precedence'] ?? ''))), ['auto_reply', 'bulk', 'junk'], true)) {
            return true;
        }

        return (bool) preg_match('/^(automatic reply|auto(-|\s)?reply|out of (the )?office|ooo\b|away from)/i', trim($subject));
    }

    private function isBounce(string $from, array $headers, string $subject): bool
    {
        if (preg_match('/^(mailer-daemon|postmaster)@/i', $from)) {
            return true;
        }
        if (str_contains(strtolower((string) ($headers['content-type'] ?? '')), 'report-type=delivery-status')) {
            return true;
        }

        return (bool) preg_match('/^(undeliverable|undelivered mail|delivery status notification \(failure\)|mail delivery failed)/i', trim($subject));
    }

    /** EC-10: find the original outbound email and mark it Bounced. */
    private function handleBounce(array $message, string $messageId): LeadEmail
    {
        $haystack = ($message['text'] ?? '').' '.strip_tags((string) ($message['html'] ?? '')).' '.($message['in_reply_to'] ?? '').' '.$this->idsString($message['references'] ?? null);
        $original = null;
        if (preg_match_all('/<?([A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+)>?/', $haystack, $m)) {
            $original = LeadEmail::where('direction', 'out')->whereIn('message_id', array_unique($m[1]))->latest('id')->first();
        }

        $bounce = LeadEmail::create([
            'lead_id' => $original?->lead_id,
            'direction' => 'in',
            'kind' => 'bounce',
            'message_id' => $messageId,
            'from_email' => $message['from_email'] ?? null,
            'subject' => Str::limit((string) ($message['subject'] ?? 'Delivery failure'), 290),
            'body_text' => $message['text'] ?? null,
            'body_html' => $message['html'] ?? null,
            'status' => $original ? 'dismissed' : 'received', // unmatched bounces stay visible in the queue
            'matched_by' => $original ? 'header' : null,
        ]);

        if ($original) {
            $reason = Str::limit(trim(preg_replace('/\s+/', ' ', (string) ($message['text'] ?? 'Hard bounce'))), 300);
            $this->mailer->markFailed($original, $reason, 'bounced');
        }

        return $bounce;
    }

    private function storeAttachments(array $attachments, ?Lead $lead): ?array
    {
        $stored = [];
        foreach ($attachments as $file) {
            if (empty($file['content'])) {
                continue;
            }
            $name = Str::limit(preg_replace('/[^A-Za-z0-9 _.\-]+/', '_', (string) ($file['name'] ?? 'attachment')), 120, '');
            if (preg_match('/\.(exe|bat|cmd|sh|js|vbs|msi|scr|php|jar|com|ps1)$/i', $name)) {
                continue; // never keep executables
            }
            $path = 'crm/inbound/'.($lead?->reference ?? 'unmatched').'/'.Str::random(8).'-'.$name;
            Storage::disk(config('crm.disk'))->put($path, $file['content']);
            $stored[] = ['name' => $name, 'path' => $path, 'disk' => config('crm.disk'), 'mime' => $file['mime'] ?? null];
        }

        return $stored ?: null;
    }

    private function cleanId(?string $id): ?string
    {
        $id = trim((string) $id);
        if ($id === '') {
            return null;
        }
        if (preg_match('/<([^>]+)>/', $id, $m)) {
            return $m[1];
        }

        return trim($id, '<> ');
    }

    /** @return array<int, string> */
    private function ids(string|array|null $value): array
    {
        if (is_array($value)) {
            $value = implode(' ', $value);
        }
        preg_match_all('/<([^>]+)>/', (string) $value, $m);

        return $m[1] ?: array_values(array_filter(preg_split('/\s+/', trim((string) $value))));
    }

    private function idsString(string|array|null $value): ?string
    {
        $ids = $this->ids($value);

        return $ids ? implode(' ', $ids) : null;
    }
}
