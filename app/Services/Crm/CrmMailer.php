<?php

namespace App\Services\Crm;

use App\Mail\CrmMail;
use App\Models\CrmSetting;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadEmail;
use App\Models\Quote;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Queues CRM emails and records each one on the lead (FR-7.1). Outbound mail carries
 * three thread markers for reply matching (FR-7.2): a stored Message-ID, a
 * plus-addressed Reply-To (quotes+rfq26270001@…) and the [RFQ-…] subject token.
 */
class CrmMailer
{
    /** Customer-facing kinds also show on the lead timeline as activities. */
    private const TIMELINE_KINDS = ['message', 'quote', 'acknowledgement'];

    /**
     * @param  array<int, string>  $to
     * @param  array<int, string>  $cc
     * @param  array<int, string>  $bcc
     * @param  array<int, array{disk: string, path: string, name: string}>  $files
     * @param  array<int, string>  $links  pamphlet download links listed in the body (EC-06)
     */
    public function send(
        ?Lead $lead,
        string $kind,
        array $to,
        string $subject,
        string $html,
        array $cc = [],
        array $bcc = [],
        array $files = [],
        ?Quote $quote = null,
        ?LeadEmail $inReplyTo = null,
    ): ?LeadEmail {
        $to = $this->clean($to);
        if ($to === []) {
            return null;
        }
        $sender = auth()->user();
        if ($sender?->email_copy_me && in_array($kind, ['message', 'quote'], true)) {
            $bcc[] = $sender->email; // "Send me a copy" from My Profile
        }
        $cc = array_values(array_diff($this->clean($cc), $to));
        $bcc = array_values(array_diff($this->clean($bcc), $to, $cc));

        if ($lead && ! str_contains($subject, '['.$lead->reference.']')) {
            $subject .= ' ['.$lead->reference.']';
        }

        $settings = CrmSetting::current();
        $domain = Str::after($settings->quotesEmail(), '@') ?: 'atli.in';
        $messageId = ($lead ? $lead->replyToken() : 'crm').'.'.Str::lower(Str::random(16)).'@'.$domain;

        $email = LeadEmail::create([
            'lead_id' => $lead?->id,
            'user_id' => auth()->id(),
            'direction' => 'out',
            'kind' => $kind,
            'message_id' => $messageId,
            'in_reply_to' => $inReplyTo?->message_id,
            'references' => $inReplyTo ? trim($inReplyTo->references.' '.$inReplyTo->message_id) : null,
            'from_email' => $settings->quotesEmail(),
            // Sent through the shared CRM mailbox (so replies thread back) under the sender's own name.
            'from_name' => $sender?->emailSenderName() ?? config('mail.from.name'),
            'to' => $to,
            'cc' => $cc ?: null,
            'bcc' => $bcc ?: null,
            'subject' => $subject,
            'body_html' => $html,
            'body_text' => trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $html)))),
            'attachments' => array_map(fn ($f) => ['name' => $f['name'], 'path' => $f['path'], 'disk' => $f['disk']], $files) ?: null,
            'status' => 'queued',
            'quote_id' => $quote?->id,
            'distributor_id' => $lead?->distributor_id,
            'assigned_user_id' => $lead?->assigned_user_id,
            'territory_state_id' => $lead?->territory_state_id,
        ]);

        $replyTo = $lead ? $this->plusAddress($settings->quotesEmail(), $lead->replyToken()) : $settings->quotesEmail();

        try {
            Mail::to($to)->cc($cc)->bcc($bcc)->queue(new CrmMail($email, $files, $replyTo));
        } catch (\Throwable $e) {
            $this->markFailed($email, $e->getMessage());
        }

        if ($lead && in_array($kind, self::TIMELINE_KINDS, true)) {
            LeadActivity::create([
                'lead_id' => $lead->id,
                'type' => 'email_out',
                'outcome' => Str::limit($subject, 140),
                'body' => 'To: '.implode(', ', $to),
                'meta' => ['lead_email_id' => $email->id, 'kind' => $kind],
            ]);
            $lead->forceFill(['last_activity_at' => now()])->saveQuietly();
        }

        return $email;
    }

    /** Permanent failure after all retries, or a hard bounce (FR-2.3, EC-10). */
    public function markFailed(LeadEmail $email, string $reason, string $status = 'failed'): void
    {
        $email->refresh();
        $email->forceFill(['status' => $status, 'error' => Str::limit($reason, 480)])->save();

        $lead = $email->lead;
        if (! $lead) {
            return;
        }

        $lead->forceFill([
            'email_failed_at' => now(),
            'email_failed_reason' => ($status === 'bounced' ? 'Bounced: ' : 'Delivery failed: ').Str::limit($email->subject.' — '.$reason, 400),
        ])->saveQuietly();

        LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => 'system',
            'outcome' => $status === 'bounced' ? 'Email bounced' : 'Email delivery failed',
            'body' => $email->subject."\n".$reason."\nFollow up by phone or WhatsApp.",
            'meta' => ['lead_email_id' => $email->id],
        ]);

        // Alert Central Admin directly (not through the queue that just failed).
        if ($email->kind === 'internal_alert') {
            return;
        }
        try {
            Mail::html(
                '<p>An email on lead <strong>'.e($lead->reference).'</strong> could not be delivered.</p>'
                .'<p><strong>'.e($email->subject).'</strong><br>'.e($reason).'</p>'
                .'<p><a href="'.e(route('admin.crm.leads.show', $lead)).'">Open the lead</a> and follow up by phone or WhatsApp.</p>',
                fn ($m) => $m->to(CrmSetting::current()->alertEmails())->subject('Email delivery problem ['.$lead->reference.']'),
            );
        } catch (\Throwable $e) {
            Log::warning('Could not send CRM delivery-failure alert.', ['lead' => $lead->reference, 'error' => $e->getMessage()]);
        }
    }

    public function plusAddress(string $address, string $token): string
    {
        [$local, $domain] = array_pad(explode('@', $address, 2), 2, '');
        $local = Str::before($local, '+');

        return $domain ? "{$local}+{$token}@{$domain}" : $address;
    }

    /** @return array<int, string> */
    private function clean(array $emails): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn ($e) => mb_strtolower(trim((string) $e)), $emails),
            fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL),
        )));
    }
}
