<?php

namespace App\Jobs;

use App\Models\WhatsappMessage;
use App\Services\Crm\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1; // failures are recorded on the message; resend from the lead page

    public function __construct(public WhatsappMessage $message) {}

    public function handle(WhatsAppService $whatsapp): void
    {
        $whatsapp->deliver($this->message);
    }
}
