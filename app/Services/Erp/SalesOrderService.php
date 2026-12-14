<?php

namespace App\Services\Erp;

use App\Models\AuditLog;
use App\Models\LeadActivity;
use App\Models\Product;
use App\Models\ProformaInvoice;
use App\Models\PurchaseOrder;
use App\Models\Quote;
use App\Models\SalesOrder;
use App\Models\User;
use App\Support\Crm\India;
use App\Support\Crm\Sequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** FR-2P-3.1 / 3.2: PO → Sales Order, and Proforma Invoices for advance collection. */
class SalesOrderService
{
    public function __construct(private DocumentBuilder $docs) {}

    public function fromPurchaseOrder(PurchaseOrder $po, User $user, array $data = []): SalesOrder
    {
        if ($po->salesOrder()->exists()) {
            throw ValidationException::withMessages(['purchase_order' => 'A sales order already exists for PO '.$po->po_number.'.']);
        }

        $po->loadMissing('quote.items', 'lead.account');
        $quote = $po->quote;
        $lead = $po->lead;

        return DB::transaction(function () use ($po, $quote, $lead, $user, $data) {
            $order = SalesOrder::create([
                'so_number' => Sequence::next('SO'),
                'lead_id' => $lead->id,
                'purchase_order_id' => $po->id,
                'quote_id' => $quote->id,
                'account_id' => $po->account_id ?? $lead->account_id,
                'order_date' => $data['order_date'] ?? today(),
                'status' => 'open',
                'buyer_name' => $quote->buyer_name ?: ($lead->company_name ?: $lead->contact_name),
                'buyer_gstin' => $po->billing_gstin ?: $quote->buyer_gstin,
                'billing_address' => $quote->billing_address,
                'billing_state_id' => $quote->billing_state_id,
                'shipping_address' => $po->shipping_address ?: $quote->shipping_address,
                'shipping_state_id' => $quote->shipping_state_id,
                'seller_state_id' => $quote->seller_state_id,
                'tax_type' => $quote->tax_type,
                'delivery_terms' => $data['delivery_terms'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? $lead->account?->payment_terms,
                'taxable_total' => $quote->taxable_total,
                'cgst_total' => $quote->cgst_total,
                'sgst_total' => $quote->sgst_total,
                'igst_total' => $quote->igst_total,
                'round_off' => $quote->round_off,
                'grand_total' => $quote->grand_total,
                'snapshot' => $quote->snapshot,
                'assigned_user_id' => $lead->assigned_user_id,
                'distributor_id' => $lead->distributor_id,
                'territory_state_id' => $lead->territory_state_id,
            ]);

            $products = Product::whereIn('id', $quote->items->pluck('product_id')->filter())->get()->keyBy('id');
            foreach ($quote->items->sortBy('position')->values() as $i => $item) {
                $product = $products->get($item->product_id);
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'sku_code' => $item->sku_code,
                    'name' => $item->name,
                    'description' => $item->description,
                    'hsn_sac' => $item->hsn_sac,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->net_unit_price,
                    'gst_rate' => $item->gst_rate,
                    'taxable_value' => $item->taxable_value,
                    'cgst' => $item->cgst,
                    'sgst' => $item->sgst,
                    'igst' => $item->igst,
                    'line_total' => $item->line_total,
                    'requires_serial' => (bool) ($product?->requires_serial ?? false),
                    'warranty_months' => (int) ($product?->warranty_months ?? config('erp.default_warranty_months')),
                    'sort_order' => $i,
                ]);
            }

            // Advance PIs raised against the quote (and payments on them) now belong to this order.
            $quotePis = ProformaInvoice::where('quote_id', $quote->id)->whereNull('sales_order_id')->pluck('id');
            if ($quotePis->isNotEmpty()) {
                ProformaInvoice::whereIn('id', $quotePis)->update(['sales_order_id' => $order->id]);
                \App\Models\Payment::whereIn('proforma_invoice_id', $quotePis)->whereNull('sales_order_id')->update(['sales_order_id' => $order->id]);
            }

            LeadActivity::create([
                'lead_id' => $lead->id, 'type' => 'system',
                'outcome' => 'Sales order '.$order->so_number.' created from PO '.$po->po_number,
                'meta' => ['sales_order_id' => $order->id],
            ]);
            AuditLog::record('sales_order.created', $order, [], ['po' => $po->po_number, 'value' => (string) $order->grand_total]);

            return $order;
        });
    }

    public function cancel(SalesOrder $order, string $reason): void
    {
        if ($order->dispatches()->exists() || $order->invoices()->exists()) {
            throw ValidationException::withMessages(['cancel_reason' => 'This order already has dispatches or invoices. Raise a credit note instead.']);
        }
        $order->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
        AuditLog::record('sales_order.cancelled', $order, [], [], $reason);
    }

    /** Proforma invoice for the order value (or an advance % of it). Never touches GST ledgers. */
    public function proforma(SalesOrder $order, User $user, array $data): ProformaInvoice
    {
        if ($order->isCancelled()) {
            throw ValidationException::withMessages(['proforma' => 'This order is cancelled.']);
        }
        $order->loadMissing('items', 'billingState', 'shippingState', 'sellerState', 'lead', 'distributor.billingState', 'purchaseOrder');

        return $this->issueProforma($order, $order->items->map(fn ($i) => [
            'sku_code' => $i->sku_code, 'name' => $i->name, 'description' => $i->description,
            'quantity' => $i->quantity, 'unit_price' => $i->unit_price, 'gst_rate' => $i->gst_rate, 'hsn_sac' => $i->hsn_sac,
        ])->all(), [
            'Sales order' => $order->so_number,
            'Customer PO' => $order->purchaseOrder?->po_number,
        ], ['sales_order_id' => $order->id, 'quote_id' => $order->quote_id], $data);
    }

    /**
     * FR-2P-3.2: a PI against the lead's Active Quote, to collect an advance before the PO arrives.
     * Payments recorded against it move onto the sales order once the PO is converted.
     */
    public function proformaFromQuote(Quote $quote, User $user, array $data): ProformaInvoice
    {
        if (! $quote->is_active || ! in_array($quote->status, ['sent', 'accepted'], true)) {
            throw ValidationException::withMessages(['proforma' => 'A proforma invoice can only be raised against the active quote that was sent to the customer.']);
        }
        if ($quote->isExpired() && $quote->status !== 'accepted') {
            throw ValidationException::withMessages(['proforma' => 'Quote '.$quote->label().' has expired. Revise it before raising a proforma invoice.']);
        }
        if ($quote->lead->isClosed() && $quote->status !== 'accepted') {
            throw ValidationException::withMessages(['proforma' => 'This lead is closed.']);
        }
        $quote->loadMissing('items', 'billingState', 'shippingState', 'sellerState', 'lead', 'distributor.billingState');

        return $this->issueProforma($quote, $quote->items->sortBy('position')->values()->map(fn ($i) => [
            'sku_code' => $i->sku_code, 'name' => $i->name, 'description' => $i->description,
            'quantity' => $i->quantity, 'unit_price' => $i->net_unit_price, 'gst_rate' => $i->gst_rate, 'hsn_sac' => $i->hsn_sac,
        ])->all(), [
            'Quotation' => $quote->label(),
        ], ['sales_order_id' => null, 'quote_id' => $quote->id], $data);
    }

    /** @param  SalesOrder|Quote  $source */
    private function issueProforma(object $source, array $lines, array $meta, array $links, array $data): ProformaInvoice
    {
        return DB::transaction(function () use ($source, $lines, $meta, $links, $data) {
            $number = Sequence::document($this->docs->seriesPrefix('PI', $source->distributor));
            $calc = $this->docs->calculate(array_map(fn ($l) => collect($l)->only(['quantity', 'unit_price', 'gst_rate', 'hsn_sac'])->all(), $lines),
                $source->sellerState, $source->billingState);

            $percent = isset($data['advance_percent']) && $data['advance_percent'] !== '' ? (float) $data['advance_percent'] : null;
            $requested = $percent ? round($calc['grand_total'] * $percent / 100) : $calc['grand_total'];
            $validUntil = now()->addDays((int) ($data['valid_days'] ?? 15))->toDateString();

            $items = collect($calc['lines'])->map(fn ($l, $i) => collect($lines[$i])->only(['sku_code', 'name', 'description'])->all()
                + collect($l)->only(['hsn_sac', 'quantity', 'unit_price', 'taxable_value', 'gst_rate', 'cgst', 'sgst', 'igst', 'line_total'])->all())->all();

            $lead = $source->lead;
            $snapshot = $this->docs->snapshot(
                'PROFORMA INVOICE', $number,
                array_filter([
                    'Date' => now()->format('d M Y'),
                    'Valid until' => \Illuminate\Support\Carbon::parse($validUntil)->format('d M Y'),
                ] + $meta),
                $this->docs->seller($source->distributor, $source->sellerState),
                $this->docs->buyer($source, $lead->contact_name, $lead->mobile, $lead->email),
                $source->tax_type, $items, $calc,
                [
                    'notes' => trim(($percent ? "Advance requested: {$percent}% = ".India::money($requested)."\n" : '').($data['notes'] ?? '')) ?: null,
                    'footer_note' => 'This is a proforma invoice for payment collection only and is not a tax invoice. A GST tax invoice will be issued on dispatch.',
                ],
            );

            $pi = ProformaInvoice::create($links + [
                'pi_number' => $number,
                'lead_id' => $source->lead_id,
                'account_id' => $source->account_id ?? $lead->account_id,
                'issue_date' => today(),
                'valid_until' => $validUntil,
                'advance_percent' => $percent,
                'amount_requested' => $requested,
                'snapshot' => $snapshot,
                'assigned_user_id' => $source->assigned_user_id,
                'distributor_id' => $source->distributor_id,
                'territory_state_id' => $source->territory_state_id,
            ] + $this->docs->totals($calc));

            $pi->forceFill(['pdf_path' => $this->docs->store($snapshot, 'proforma', $pi->fileName())])->save();
            AuditLog::record('proforma.issued', $pi, [], ['amount_requested' => $requested]);
            LeadActivity::create([
                'lead_id' => $pi->lead_id, 'type' => 'system',
                'outcome' => 'Proforma invoice '.$number.' issued — '.India::money($requested),
                'meta' => ['proforma_invoice_id' => $pi->id],
            ]);

            return $pi;
        });
    }
}
