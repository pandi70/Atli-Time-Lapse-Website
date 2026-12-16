<?php

namespace App\Mail;

use App\Models\CompanySetting;
use App\Models\LeadEmail;
use App\Services\Crm\CrmMailer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Every email the CRM sends (FR-2.2, FR-6.6, FR-7.1). Queued with 3 retries and
 * exponential back-off; a permanent failure is surfaced on the lead (FR-2.3).
 */
class CrmMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> seconds between retries (exponential) */
    public array $backoff = [30, 120, 600];

    /**
     * @param  array<int, array{disk: string, path: string, name: string}>  $files
     */
    public function __construct(
        public LeadEmail $email,
        public array $files = [],
        public ?string $replyToAddress = null,
    ) {}

    public function envelope(): Envelope
    {
        $settings = CompanySetting::current();

        $fromAddress = config('mail.from.address');

        return new Envelope(
            from: $fromAddress ? new Address($fromAddress, $this->email->from_name ?: (string) config('mail.from.name')) : null,
            subject: (string) $this->email->subject,
            replyTo: $this->replyToAddress ? [new Address($this->replyToAddress, $settings->company_name)] : [],
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            messageId: $this->email->message_id,
            references: array_filter(explode(' ', (string) $this->email->references)),
            text: ['X-CRM-Email-Id' => (string) $this->email->id] + ($this->email->in_reply_to ? ['In-Reply-To' => '<'.$this->email->in_reply_to.'>'] : []),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.crm.message',
            with: ['settings' => CompanySetting::current(), 'html' => $this->email->body_html],
        );
    }

    public function attachments(): array
    {
        return array_map(
            fn (array $file) => Attachment::fromStorageDisk($file['disk'], $file['path'])->as($file['name']),
            $this->files,
        );
    }

    public function failed(Throwable $e): void
    {
        app(CrmMailer::class)->markFailed($this->email, $e->getMessage());
    }
}
