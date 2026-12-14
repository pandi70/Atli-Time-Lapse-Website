<?php

namespace App\Console\Commands;

use App\Models\CrmSetting;
use App\Models\Invoice;
use App\Services\Crm\CrmMailer;
use App\Support\Crm\India;
use Illuminate\Console\Command;

/**
 * FR-2P-4.2 aging alerts: refresh every open invoice's status (Overdue flips on the due date)
 * and mail Central Admin / Finance a digest of what is overdue.
 */
class ErpReceivablesDigest extends Command
{
    protected $signature = 'erp:receivables-digest {--no-mail : Only refresh statuses}';

    protected $description = 'Refresh invoice payment statuses and email the overdue receivables digest';

    public function handle(CrmMailer $mailer): int
    {
        $open = Invoice::where('status', 'finalized')->where('payment_status', '!=', 'paid')->get();
        $open->each->recalculate();
        $overdue = $open->where('payment_status', 'overdue')->sortBy('due_date');

        $this->info("Refreshed {$open->count()} open invoice(s); {$overdue->count()} overdue.");

        if ($overdue->isEmpty() || $this->option('no-mail')) {
            return self::SUCCESS;
        }

        $rows = $overdue->map(fn (Invoice $i) => '<tr><td style="padding:4px 8px">'.e($i->invoice_number).'</td><td style="padding:4px 8px">'.e($i->buyer_name)
            .'</td><td style="padding:4px 8px">'.$i->due_date->format('d M Y').' ('.$i->due_date->diffInDays(today()).' days)</td><td style="padding:4px 8px;text-align:right">'
            .India::money($i->balance_due).'</td></tr>')->implode('');

        $html = '<p><strong>'.$overdue->count().'</strong> invoice(s) are past their due date, totalling <strong>'.India::money($overdue->sum('balance_due')).'</strong>.</p>'
            .'<table style="border-collapse:collapse;font-size:13px"><tr style="background:#f5f5f4"><th style="padding:4px 8px;text-align:left">Invoice</th><th style="padding:4px 8px;text-align:left">Customer</th>'
            .'<th style="padding:4px 8px;text-align:left">Due</th><th style="padding:4px 8px;text-align:right">Balance</th></tr>'.$rows.'</table>'
            .'<p><a href="'.e(route('admin.erp.receivables.index')).'">Open the receivables aging report</a></p>';

        $mailer->send(null, 'internal_alert', CrmSetting::current()->alertEmails(), 'Overdue receivables: '.$overdue->count().' invoice(s)', $html);

        return self::SUCCESS;
    }
}
