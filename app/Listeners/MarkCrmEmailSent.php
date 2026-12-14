<?php

namespace App\Listeners;

use App\Models\LeadEmail;
use Illuminate\Mail\Events\MessageSent;

/**
 * Flips a CRM email from "queued" to "sent" once the mailer has handed it over.
 */
class MarkCrmEmailSent
{
    public function handle(MessageSent $event): void
    {
        $id = $event->message->getHeaders()->get('X-CRM-Email-Id')?->getBodyAsString();
        if (! $id) {
            return;
        }

        LeadEmail::whereKey((int) $id)->whereIn('status', ['queued', 'failed'])->update([
            'status' => 'sent', 'sent_at' => now(), 'error' => null,
        ]);
    }
}
