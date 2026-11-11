<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Generic notification for support forms (warranty registration, service requests).
 */
class SupportRequestSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string|null>  $fields  Label => value pairs shown in the email.
     */
    public function __construct(
        public string $heading,
        public string $senderEmail,
        public array $fields,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->heading,
            replyTo: [$this->senderEmail],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.support-request-submitted');
    }
}
