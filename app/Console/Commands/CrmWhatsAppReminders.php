<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Lead;
use App\Services\Crm\WhatsAppService;
use App\Support\Crm\India;
use App\Support\Crm\Pipeline;
use Illuminate\Console\Command;

/**
 * SRS §5.7 optional module: automatic WhatsApp PO reminders (Verbal Confirmation leads on their
 * PO follow-up date) and payment reminders (overdue invoices, every N days).
 */
class CrmWhatsAppReminders extends Command
{
    protected $signature = 'crm:whatsapp-reminders {--dry-run : List what would be sent}';

    protected $description = 'Send WhatsApp PO and payment reminders (approved templates)';

    public function handle(WhatsAppService $whatsapp): int
    {
        if (! $whatsapp->enabled()) {
            $this->info('WhatsApp Business API is not enabled; nothing sent.');

            return self::SUCCESS;
        }
        $dry = (bool) $this->option('dry-run');
        $today = today(config('crm.display_timezone'));

        $po = 0;
        Lead::where('stage', Pipeline::VERBAL)
            ->whereNotNull('po_follow_up_date')->whereDate('po_follow_up_date', '<=', $today)
            ->where(fn ($q) => $q->whereNull('po_reminder_sent_on')->orWhereColumn('po_reminder_sent_on', '<', 'po_follow_up_date'))
            ->with('activeQuote')->chunkById(100, function ($leads) use ($whatsapp, $dry, $today, &$po) {
                foreach ($leads as $lead) {
                    if (! $lead->activeQuote || ! WhatsAppService::waId($lead->mobile)) {
                        continue;
                    }
                    $po++;
                    if ($dry) {
                        $this->line("PO reminder → {$lead->reference}");

                        continue;
                    }
                    $whatsapp->sendTemplate($lead, 'po_reminder', [$lead->contact_name, $lead->activeQuote->label(), $lead->reference], null, $lead->activeQuote);
                    $lead->forceFill(['po_reminder_sent_on' => $today])->save();
                }
            });

        $pay = 0;
        $every = max(1, (int) config('whatsapp.payment_reminder_every_days', 7));
        Invoice::where('status', 'finalized')->where('payment_status', 'overdue')->where('balance_due', '>', 0)
            ->where(fn ($q) => $q->whereNull('last_reminder_at')->orWhere('last_reminder_at', '<', now()->subDays($every)))
            ->with('lead')->chunkById(100, function ($invoices) use ($whatsapp, $dry, &$pay) {
                foreach ($invoices as $invoice) {
                    if (! $invoice->lead || ! WhatsAppService::waId($invoice->lead->mobile)) {
                        continue;
                    }
                    $pay++;
                    if ($dry) {
                        $this->line("Payment reminder → {$invoice->invoice_number}");

                        continue;
                    }
                    $whatsapp->sendTemplate($invoice->lead, 'payment_reminder', [
                        $invoice->buyer_name, $invoice->invoice_number, India::money($invoice->balance_due), $invoice->due_date?->format('d M Y') ?? '-',
                    ], null, $invoice);
                    $invoice->forceFill(['last_reminder_at' => now()])->saveQuietly();
                }
            });

        $this->info(($dry ? 'Would send' : 'Queued')." {$po} PO reminder(s) and {$pay} payment reminder(s).");

        return self::SUCCESS;
    }
}
