<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Models\Invoice;
use App\Support\Crm\India;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** FR-2P-4.2: Receivables Aging Report (0–15, 16–30, 31–60, 60+ days outstanding). */
class ReceivablesController extends ErpController
{
    public function index(Request $request): View|StreamedResponse
    {
        $invoices = Invoice::visibleTo($request->user())->where('status', 'finalized')->get();
        $invoices->each->recalculate();
        $open = $invoices->where('balance_due', '>', 0)->sortBy('invoice_date')->values();

        $buckets = collect(config('erp.aging_buckets'))->map(fn () => 0.0)->all();
        $rows = [];
        foreach ($open as $invoice) {
            $days = $invoice->daysOutstanding();
            $bucket = $this->bucket($days);
            $buckets[$bucket] += (float) $invoice->balance_due;

            $key = $invoice->account_id ?: 'n'.$invoice->buyer_name;
            $rows[$key] ??= ['name' => $invoice->buyer_name, 'gstin' => $invoice->buyer_gstin, 'account_id' => $invoice->account_id,
                'buckets' => array_map(fn () => 0.0, $buckets), 'total' => 0.0, 'invoices' => 0, 'overdue' => 0];
            $rows[$key]['buckets'][$bucket] += (float) $invoice->balance_due;
            $rows[$key]['total'] += (float) $invoice->balance_due;
            $rows[$key]['invoices']++;
            $rows[$key]['overdue'] += $invoice->payment_status === 'overdue' ? 1 : 0;
        }
        $rows = collect($rows)->sortByDesc('total')->values();

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($open) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Invoice', 'Date', 'Due', 'Customer', 'GSTIN', 'Total', 'Paid', 'Credit notes', 'Balance', 'Days outstanding', 'Bucket', 'Status'], ',', '"', '');
                foreach ($open as $i) {
                    fputcsv($out, [$i->invoice_number, $i->invoice_date->format('Y-m-d'), $i->due_date?->format('Y-m-d'), $i->buyer_name, $i->buyer_gstin,
                        $i->grand_total, $i->amount_paid, $i->credit_total, $i->balance_due, $i->daysOutstanding(), $this->bucket($i->daysOutstanding()), $i->paymentLabel()], ',', '"', '');
                }
                fclose($out);
            }, 'receivables-aging-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
        }

        return view('admin.erp.receivables.index', [
            'buckets' => $buckets,
            'rows' => $rows,
            'open' => $open,
            'total' => $open->sum('balance_due'),
            'overdueTotal' => $open->where('payment_status', 'overdue')->sum('balance_due'),
            'money' => fn ($v) => India::money($v),
        ]);
    }

    private function bucket(int $days): string
    {
        foreach (config('erp.aging_buckets') as $label => [$min, $max]) {
            if ($days >= $min && ($max === null || $days <= $max)) {
                return $label;
            }
        }

        return array_key_last(config('erp.aging_buckets'));
    }
}
