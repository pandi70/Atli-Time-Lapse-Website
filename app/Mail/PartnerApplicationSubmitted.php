<?php

namespace App\Mail;

use App\Models\PartnerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PartnerApplicationSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PartnerApplication $application,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New partner application from {$this->application->company_name}",
            replyTo: [$this->application->business_email],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.partner-application-submitted',
        );
    }
}
