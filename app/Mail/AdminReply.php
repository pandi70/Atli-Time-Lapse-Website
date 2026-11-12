<?php

namespace App\Mail;

use App\Models\CompanySetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A reply written by an admin from the inbox detail page.
 */
class AdminReply extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $replySubject,
        public string $body,
        public CompanySetting $settings,
    ) {}

    public function envelope(): Envelope
    {
        $replyTo = $this->settings->support_email ?: $this->settings->mail_from_address;

        return new Envelope(
            subject: $this->replySubject,
            replyTo: $replyTo ? [new Address($replyTo, $this->settings->company_name)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-reply', text: 'emails.admin-reply-text');
    }
}
