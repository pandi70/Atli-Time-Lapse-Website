<?php

namespace App\Services\Erp;

use App\Models\AuditLog;
use App\Models\Dispatch;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LeadActivity;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SerialNumber;
use App\Models\User;
use App\Support\Crm\India;
use App\Support\Crm\Sequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-2P-3.3: GST tax invoices. Drafts are freely editable and carry no number; finalising
 * assigns the next gap-free FY number (INV/26-27/0001), freezes a snapshot + PDF and binds
 * serials to the invoice. Finalised invoices are never edited or deleted: corrections go
 * through credit/debit notes. Partial invoicing (EC-18) is per line quantity.
 */
class InvoiceService
{
    public function __construct(private DocumentBuilder $docs) {}

    /** Units of a sales-order line already on finalised invoices or other drafts. */
    public function committed(SalesOrderItem $item, ?Invoice $except = null): int
    {
        return (int) InvoiceItem::where('sales_order_item_id', $item->id)
            ->whereHas('invoice', fn ($q) => $q->when($except, fn ($q) => $q->whereKeyNot($except->id)))
            ->sum('quantity');
    }

    /** Suggested quantities: what a dispatch shipped and is not yet invoiced, else everything still open. */
    public function suggestedQuantities(SalesOrder $order, ?Dispatch $dispatch = null): array
    {
        $order->loadMissing('items');
        if ($dispatch) {
            return $dispatch->items->mapWithKeys(fn ($d) => [$d->sales_order_item_id => max(0, $d->quantity - $d->invoiced_qty)])->all();
        }

        return $order->items->mapWithKeys(fn ($i) => [$i->id => max(0, $i->quantity - $this->committed($i))])->all();
    }

    public function createDraft(SalesOrder $order, ?Dispatch $dispatch, array $quantities, User $user): Invoice
    {
        if ($order->isCancelled()) {
            throw ValidationException::withMessages(['invoice' => 'This order is cancelled.']);
        }
        if ($dispatch && ! $dispatch->salesOrder->is($order)) {
            abort(404);
        }
        $order->loadMissing('items', 'account', 'billingState', 'sellerState', 'lead');
        $lines = $this->validatedLines($order, $dispatch, $quantities);

        return DB::transaction(function () use ($order, $dispatch, $lines) {
            $date = today();
            $invoice = Invoice::create([
                'sales_order_id' => $order->id,
                'dispatch_id' => $dispatch?->id,
                'lead_id' => $order->lead_id,
                'account_id' => $order->account_id,
                'status' => 'draft',
                'invoice_date' => $date,
                'due_date' => $date->copy()->addDays($order->account?->creditTermsDays() ?? config('erp.default_payment_terms_days')),
                'buyer_name' => $order->buyer_name,
                'buyer_gstin' => $order->buyer_gstin,
                'billing_address' => $order->billing_address,
                'billing_state_id' => $order->billing_state_id,
                'shipping_address' => $dispatch?->shipping_address ?: $order->shipping_address,
                'shipping_state_id' => $order->shipping_state_id,
                'seller_state_id' => $order->seller_state_id,
                'tax_type' => $order->tax_type,
                'assigned_user_id' => $order->assigned_user_id,
                'distributor_id' => $order->distributor_id,
                'territory_state_id' => $order->territory_state_id,
            ]);
            $this->writeLines($invoice, $order, $dispatch, $lines);

            return $invoice;
        });
    }

    /** EC-15 optimistic lock: a stale form is rejected rather than overwriting someone else's save. */
    public function updateDraft(Invoice $invoice, array $data, ?array $quantities = null): Invoice
    {
        $this->assertDraft($invoice);
        if ((int) ($data['lock_version'] ?? 0) !== (int) $invoice->lock_version) {
            throw ValidationException::withMessages(['lock_version' => 'This draft was changed by someone else since you opened it. Reload and try again.']);
        }

        return DB::transaction(function () use ($invoice, $data, $quantities) {
            $invoice->fill([
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'reverse_charge' => (bool) ($data['reverse_charge'] ?? false),
                'shipping_address' => $data['shipping_address'] ?? $invoice->shipping_address,
                'eway_bill_number' => $data['eway_bill_number'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $invoice->lock_version++;
            $invoice->save();

            if ($quantities !== null) {
                $order = $invoice->salesOrder()->with('items')->first();
                $lines = $this->validatedLines($order, $invoice->dispatch, $quantities, $invoice);
                $invoice->items()->delete();
                $this->writeLines($invoice, $order, $invoice->dispatch, $lines);
            }

            return $invoice->refresh();
        });
    }

    /**
     * Credit-limit check (Phase 2 customer master): returns a warning, or null.
     */
    public function creditWarning(Invoice $invoice): ?string
    {
        $account = $invoice->account;
        if (! $account || ! $account->credit_limit) {
            return null;
        }
        $exposure = $account->outstanding() + (float) $invoice->grand_total;

        return $exposure > (float) $account->credit_limit
            ? 'This invoice takes '.$account->name.' to '.India::money($exposure).' outstanding, over its credit limit of '.India::money($account->credit_limit).'.'
            : null;
    }

    public function finalize(Invoice $invoice, User $user, bool $overrideCredit = false): Invoice
    {
        $this->assertDraft($invoice);
        $invoice->loadMissing('items', 'salesOrder.items', 'account', 'billingState', 'shippingState', 'sellerState', 'lead', 'distributor', 'dispatch');

        if ($invoice->items->isEmpty()) {
            throw ValidationException::withMessages(['invoice' => 'Add at least one line before finalising.']);
        }
        if ($invoice->invoice_date->gt(today())) {
            throw ValidationException::withMessages(['invoice_date' => 'A tax invoice cannot be dated in the future.']);
        }
        if (($warning = $this->creditWarning($invoice)) && ! $overrideCredit) {
            throw ValidationException::withMessages(['credit' => $warning.' Tick "Finalise anyway" to proceed.']);
        }

        $prefix = $this->docs->seriesPrefix('INV', $invoice->distributor);
        $fy = India::fyCode($invoice->invoice_date);
        $lastDate = Invoice::where('status', 'finalized')->where('invoice_number', 'like', $this->numberStem($prefix, $fy).'%')->max('invoice_date');
        if ($lastDate && $invoice->invoice_date->lt(Carbon::parse($lastDate))) {
            throw ValidationException::withMessages(['invoice_date' => 'Invoice date cannot be earlier than the last issued invoice ('.Carbon::parse($lastDate)->format('d M Y').') in this series.']);
        }

        DB::transaction(function () use ($invoice, $user, $prefix, $fy) {
            $fresh = Invoice::whereKey($invoice->id)->lockForUpdate()->first();
            if (! $fresh->isDraft()) {
                throw ValidationException::withMessages(['invoice' => 'This invoice was already finalised.']);
            }

            // Re-check quantities under lock (another invoice may have been finalised meanwhile).
            foreach ($invoice->items as $line) {
                if ($line->salesOrderItem) {
                    $soItem = SalesOrderItem::whereKey($line->sales_order_item_id)->lockForUpdate()->first();
                    if ($soItem->invoiced_qty + $line->quantity > $soItem->quantity) {
                        throw ValidationException::withMessages(['invoice' => "{$soItem->name}: only ".($soItem->quantity - $soItem->invoiced_qty).' unit(s) left to invoice.']);
                    }
                }
            }

            $number = Sequence::document($prefix, $fy);
            $invoice->invoice_number = $number;

            foreach ($invoice->items as $line) {
                if ($line->sales_order_item_id) {
                    SalesOrderItem::whereKey($line->sales_order_item_id)->increment('invoiced_qty', $line->quantity);
                }
                if ($invoice->dispatch_id && $line->sales_order_item_id) {
                    $invoice->dispatch->items()->where('sales_order_item_id', $line->sales_order_item_id)->increment('invoiced_qty', $line->quantity);
                }
                if ($line->serials) {
                    SerialNumber::whereIn('serial', $line->serials)->update(['invoice_id' => $invoice->id]);
                }
            }

            $snapshot = $this->snapshot($invoice);
            $invoice->forceFill([
                'status' => 'finalized',
                'finalized_at' => now(),
                'finalized_by' => $user->id,
                'snapshot' => $snapshot,
            ])->save();
            $invoice->forceFill(['pdf_path' => $this->docs->store($snapshot, 'invoices', $invoice->fileName())])->saveQuietly();

            LeadActivity::create([
                'lead_id' => $invoice->lead_id, 'type' => 'system',
                'outcome' => 'Tax invoice '.$number.' issued — '.India::money($invoice->grand_total),
            ]);
            AuditLog::record('invoice.finalized', $invoice, [], ['number' => $number, 'total' => (string) $invoice->grand_total]);
        });

        $invoice->recalculate();
        $invoice->salesOrder->refreshStatus();

        return $invoice->refresh();
    }

    /** e-Invoice IRN / Ack and e-way bill: recorded after IRP registration, printed on the PDF. */
    public function recordEInvoice(Invoice $invoice, array $data): Invoice
    {
        if (! $invoice->isFinal()) {
            throw ValidationException::withMessages(['irn' => 'Finalise the invoice first.']);
        }
        if ($invoice->irn && $invoice->irn !== ($data['irn'] ?? null)) {
            throw ValidationException::withMessages(['irn' => 'An IRN is already recorded for this invoice.']);
        }

        $old = $invoice->only(['irn', 'ack_number', 'ack_date', 'eway_bill_number']);
        $invoice->forceFill([
            'irn' => $data['irn'] ?? null,
            'ack_number' => $data['ack_number'] ?? null,
            'ack_date' => $data['ack_date'] ?? null,
            'eway_bill_number' => $data['eway_bill_number'] ?? $invoice->eway_bill_number,
        ]);
        $snapshot = $invoice->snapshot;
        $snapshot['einvoice'] = array_filter([
            'irn' => $invoice->irn, 'ack_number' => $invoice->ack_number,
            'ack_date' => $invoice->ack_date?->format('d M Y H:i'), 'eway_bill_number' => $invoice->eway_bill_number,
        ]);
        $invoice->snapshot = $snapshot;
        $invoice->save();
        $invoice->forceFill(['pdf_path' => $this->docs->store($snapshot, 'invoices', $invoice->fileName())])->saveQuietly();
        AuditLog::record('invoice.einvoice_recorded', $invoice, $old, $invoice->only(['irn', 'ack_number', 'ack_date', 'eway_bill_number']));

        return $invoice;
    }

    public function deleteDraft(Invoice $invoice): void
    {
        $this->assertDraft($invoice);
        $invoice->items()->delete();
        $invoice->delete();
    }

    public function snapshot(Invoice $invoice): array
    {
        $invoice->loadMissing('items', 'salesOrder.purchaseOrder', 'lead', 'dispatch');
        $calc = $this->calc($invoice);
        $order = $invoice->salesOrder;

        return $this->docs->snapshot(
            'TAX INVOICE',
            $invoice->label(),
            array_filter([
                'Invoice date' => $invoice->invoice_date->format('d M Y'),
                'Due date' => $invoice->due_date?->format('d M Y'),
                'Sales order' => $order->so_number,
                'Customer PO' => $order->purchaseOrder ? $order->purchaseOrder->po_number.' dt. '.$order->purchaseOrder->po_date->format('d M Y') : null,
                'Delivery challan' => $invoice->dispatch?->challan_number,
                'Place of supply' => $invoice->billingState ? $invoice->billingState->name.' ('.$invoice->billingState->gst_code.')' : null,
                'Reverse charge' => $invoice->reverse_charge ? 'Yes' : 'No',
                'E-way bill' => $invoice->eway_bill_number,
            ]),
            $this->docs->seller($invoice->distributor, $invoice->sellerState),
            $this->docs->buyer($invoice, $invoice->lead?->contact_name, $invoice->lead?->mobile, $invoice->lead?->email),
            $invoice->tax_type,
            $invoice->items->map(fn ($i) => $i->only(['sku_code', 'name', 'description', 'hsn_sac', 'quantity', 'unit_price', 'taxable_value', 'gst_rate', 'cgst', 'sgst', 'igst', 'line_total', 'serials']))->all(),
            $calc,
            [
                'notes' => $invoice->notes,
                'warranty_note' => $invoice->items->contains(fn ($i) => ! empty($i->serials))
                    ? 'Warranty for the serial numbers listed runs from the dispatch date as per the warranty terms.' : null,
                'reverse_charge' => $invoice->reverse_charge,
                'einvoice' => array_filter(['irn' => $invoice->irn, 'ack_number' => $invoice->ack_number, 'eway_bill_number' => $invoice->eway_bill_number]),
            ],
        );
    }

    private function calc(Invoice $invoice): array
    {
        return $this->docs->calculate($invoice->items->map(fn ($i) => [
            'quantity' => $i->quantity, 'unit_price' => $i->unit_price, 'gst_rate' => $i->gst_rate, 'hsn_sac' => $i->hsn_sac,
        ])->all(), $invoice->sellerState, $invoice->billingState);
    }

    /** @return array<int, array{0: SalesOrderItem, 1: int}> */
    private function validatedLines(SalesOrder $order, ?Dispatch $dispatch, array $quantities, ?Invoice $except = null): array
    {
        $lines = [];
        foreach ($order->items as $item) {
            $qty = (int) ($quantities[$item->id] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $open = $item->quantity - $this->committed($item, $except);
            if ($qty > $open) {
                throw ValidationException::withMessages(["qty.{$item->id}" => "Only {$open} × {$item->name} left to invoice (other invoices or drafts hold the rest)."]);
            }
            if ($dispatch) {
                $dItem = $dispatch->items->firstWhere('sales_order_item_id', $item->id);
                $left = $dItem ? $dItem->quantity - $dItem->invoiced_qty : 0;
                if ($qty > $left) {
                    throw ValidationException::withMessages(["qty.{$item->id}" => "Challan {$dispatch->challan_number} has only {$left} × {$item->name} to invoice."]);
                }
            }
            $lines[] = [$item, $qty];
        }
        if (! $lines) {
            throw ValidationException::withMessages(['invoice' => 'Enter a quantity for at least one line.']);
        }

        return $lines;
    }

    private function writeLines(Invoice $invoice, SalesOrder $order, ?Dispatch $dispatch, array $lines): void
    {
        $invoice->loadMissing('sellerState', 'billingState');
        $calc = $this->docs->calculate(array_map(fn ($l) => [
            'quantity' => $l[1], 'unit_price' => $l[0]->unit_price, 'gst_rate' => $l[0]->gst_rate, 'hsn_sac' => $l[0]->hsn_sac,
        ], $lines), $invoice->sellerState, $invoice->billingState);

        foreach ($lines as $n => [$item, $qty]) {
            $serials = $dispatch && $item->requires_serial
                ? SerialNumber::where('dispatch_id', $dispatch->id)->where('product_id', $item->product_id)->whereNull('invoice_id')->orderBy('serial')->limit($qty)->pluck('serial')->all()
                : null;
            $row = $calc['lines'][$n];
            $invoice->items()->create([
                'sales_order_item_id' => $item->id,
                'product_id' => $item->product_id,
                'sku_code' => $item->sku_code,
                'name' => $item->name,
                'description' => $item->description,
                'hsn_sac' => $item->hsn_sac,
                'quantity' => $qty,
                'unit_price' => $item->unit_price,
                'gst_rate' => $item->gst_rate,
                'taxable_value' => $row['taxable_value'],
                'cgst' => $row['cgst'],
                'sgst' => $row['sgst'],
                'igst' => $row['igst'],
                'line_total' => $row['line_total'],
                'serials' => $serials ?: null,
            ]);
        }

        $invoice->forceFill($this->docs->totals($calc) + ['balance_due' => $calc['grand_total']])->save();
    }

    private function numberStem(string $prefix, string $fy): string
    {
        return sprintf('%s/%s-%s/', $prefix, substr($fy, 0, 2), substr($fy, 2, 2));
    }

    private function assertDraft(Invoice $invoice): void
    {
        if (! $invoice->isDraft()) {
            throw ValidationException::withMessages(['invoice' => 'Finalised invoices cannot be changed or deleted. Raise a credit or debit note instead.']);
        }
    }
}
