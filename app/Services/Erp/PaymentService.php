<?php

namespace App\Services\Erp;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\LeadActivity;
use App\Models\Payment;
use App\Models\ProformaInvoice;
use App\Models\SalesOrder;
use App\Models\User;
use App\Support\Crm\India;
use App\Support\Crm\Sequence;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * FR-2P-4.1 / 4.2: receipts against a tax invoice, a proforma invoice (advance) or a sales
 * order. Advances sit unapplied until applied to an invoice; invoice status and balances
 * follow automatically.
 */
class PaymentService
{
    public function __construct(private DocumentBuilder $docs) {}

    public function record(array $data, ?UploadedFile $file, User $user): Payment
    {
        $invoice = isset($data['invoice_id']) ? Invoice::find($data['invoice_id']) : null;
        $proforma = isset($data['proforma_invoice_id']) ? ProformaInvoice::find($data['proforma_invoice_id']) : null;
        $order = isset($data['sales_order_id']) ? SalesOrder::find($data['sales_order_id']) : ($invoice?->salesOrder ?? $proforma?->salesOrder);
        $amount = round((float) $data['amount'], 2);

        if (! $invoice && ! $proforma && ! $order) {
            throw ValidationException::withMessages(['invoice_id' => 'Record the payment against an invoice, proforma invoice or sales order.']);
        }
        if ($invoice) {
            if (! $invoice->isFinal()) {
                throw ValidationException::withMessages(['invoice_id' => 'Payments can only be recorded against a finalised invoice.']);
            }
            $invoice->recalculate();
            if ($amount > (float) $invoice->balance_due + 1) {
                throw ValidationException::withMessages(['amount' => 'This is more than the balance due of '.India::money($invoice->balance_due).'. Record the excess as an advance against the order.']);
            }
        }

        $owner = $invoice ?? $proforma ?? $order;

        $payment = DB::transaction(function () use ($data, $file, $user, $invoice, $proforma, $order, $owner, $amount) {
            $payment = Payment::create([
                'receipt_number' => Sequence::document($this->docs->seriesPrefix('RCPT', $owner->distributor)),
                'account_id' => $owner->account_id,
                'lead_id' => $owner->lead_id,
                'sales_order_id' => $order?->id,
                'invoice_id' => $invoice?->id,
                'proforma_invoice_id' => $proforma?->id,
                'kind' => $data['kind'],
                'amount' => $amount,
                'payment_date' => $data['payment_date'],
                'mode' => $data['kind'] === 'tds' ? 'TDS' : $data['mode'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'assigned_user_id' => $owner->assigned_user_id,
                'distributor_id' => $owner->distributor_id,
                'territory_state_id' => $owner->territory_state_id,
            ]);

            if ($file) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
                $payment->forceFill([
                    'attachment_path' => $file->storeAs('erp/payments', Str::slug(str_replace('/', '-', $payment->receipt_number)).'-'.Str::random(6).'.'.$ext, config('crm.disk')),
                    'attachment_name' => Str::limit($file->getClientOriginalName(), 190, ''),
                ])->saveQuietly();
            }

            if ($payment->lead_id) {
                LeadActivity::create([
                    'lead_id' => $payment->lead_id, 'type' => 'system',
                    'outcome' => $payment->kindLabel().' received '.India::money($amount).' ('.$payment->mode.($payment->reference ? ' '.$payment->reference : '').')',
                    'body' => 'Receipt '.$payment->receipt_number.($invoice ? ' against '.$invoice->invoice_number : ''),
                ]);
            }

            return $payment;
        });

        $invoice?->recalculate();

        return $payment;
    }

    /** Apply an unapplied advance to an invoice of the same order; splits the receipt if it is larger. */
    public function apply(Payment $payment, Invoice $invoice): Payment
    {
        if ($payment->invoice_id) {
            throw ValidationException::withMessages(['payment' => 'This receipt is already applied to an invoice.']);
        }
        if (! $invoice->isFinal() || ($payment->sales_order_id && $payment->sales_order_id !== $invoice->sales_order_id)) {
            throw ValidationException::withMessages(['invoice_id' => 'Choose a finalised invoice of the same sales order.']);
        }
        $invoice->recalculate();
        $balance = (float) $invoice->balance_due;
        if ($balance <= 0) {
            throw ValidationException::withMessages(['invoice_id' => 'That invoice is already fully paid.']);
        }

        DB::transaction(function () use ($payment, $invoice, $balance) {
            if ((float) $payment->amount > $balance + 0.5) {
                // Keep the remainder as a separate unapplied receipt line with the same number suffix.
                $remainder = $payment->replicate(['invoice_id']);
                $remainder->receipt_number = $payment->receipt_number.'-R'.(Payment::where('receipt_number', 'like', $payment->receipt_number.'-R%')->count() + 1);
                $remainder->amount = round((float) $payment->amount - $balance, 2);
                $remainder->save();
                $payment->amount = $balance;
            }
            $payment->invoice_id = $invoice->id;
            $payment->save();
            AuditLog::record('payment.applied', $payment, [], ['invoice' => $invoice->invoice_number, 'amount' => (string) $payment->amount]);
        });

        $invoice->recalculate();

        return $payment;
    }

    public function delete(Payment $payment): void
    {
        if ($payment->last_exported_at) {
            throw ValidationException::withMessages(['payment' => 'This receipt was already exported to accounts. Reverse it in your accounting system first, then contact Central Admin.']);
        }
        $invoice = $payment->invoice;
        AuditLog::record('payment.deleted', $payment, $payment->only(['receipt_number', 'amount', 'invoice_id', 'reference']), []);
        if ($payment->attachment_path) {
            Storage::disk(config('crm.disk'))->delete($payment->attachment_path);
        }
        $payment->delete();
        $invoice?->recalculate();
    }

    public function receiptSnapshot(Payment $payment): array
    {
        $payment->loadMissing('invoice', 'proforma', 'salesOrder.sellerState', 'salesOrder.distributor', 'lead');
        $order = $payment->salesOrder ?? $payment->invoice?->salesOrder;

        return [
            'title' => 'PAYMENT RECEIPT',
            'number' => $payment->receipt_number,
            'receipt' => true,
            'meta' => array_filter([
                'Date' => $payment->payment_date->format('d M Y'),
                'Received from' => $payment->payerName(),
                'Towards' => $payment->invoice ? 'Tax invoice '.$payment->invoice->invoice_number
                    : ($payment->proforma ? 'Proforma '.$payment->proforma->pi_number : ($order ? 'Sales order '.$order->so_number : null)),
                'Payment type' => $payment->kindLabel(),
                'Mode' => $payment->mode,
                'UTR / reference' => $payment->reference,
            ]),
            'seller' => $this->docs->seller($order?->distributor, $order?->sellerState),
            'amount' => (float) $payment->amount,
            'amount_in_words' => India::amountInWords((float) $payment->amount),
            'notes' => $payment->notes,
            'issued_at' => now()->toIso8601String(),
        ];
    }
}
