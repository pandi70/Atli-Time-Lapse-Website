<?php

namespace App\Services\Erp;

use App\Models\AuditLog;
use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\Invoice;
use App\Models\LeadActivity;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Crm\India;
use App\Support\Crm\Sequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Credit and debit notes linked to a finalised invoice (FR-2P-3.3). Two shapes:
 *   items  → returned / cancelled quantities at the invoiced unit price (credit only; optional restock)
 *   amount → a value adjustment (rate difference, short supply, extra charge) at a GST rate
 * Numbered gap-free on finalise (CN/26-27/0001, DN/26-27/0001); never deleted after that.
 */
class CreditNoteService
{
    public function __construct(private DocumentBuilder $docs, private StockService $stock) {}

    /** Units of an invoice line already credited on finalised notes or other drafts. */
    public function credited(int $invoiceItemId, ?CreditNote $except = null): int
    {
        return (int) CreditNoteItem::where('invoice_item_id', $invoiceItemId)
            ->whereHas('note', fn ($q) => $q->where('type', 'credit')->when($except, fn ($q) => $q->whereKeyNot($except->id)))
            ->sum('quantity');
    }

    public function createDraft(Invoice $invoice, array $data, User $user): CreditNote
    {
        if (! $invoice->isFinal()) {
            throw ValidationException::withMessages(['invoice' => 'Notes can only be raised against a finalised invoice.']);
        }
        $type = $data['type'] === 'debit' ? 'debit' : 'credit';
        $mode = $type === 'debit' ? 'amount' : ($data['mode'] ?? 'items');
        $invoice->loadMissing('items', 'sellerState', 'billingState');

        $lines = [];
        if ($mode === 'items') {
            foreach ($invoice->items as $item) {
                $qty = (int) ($data['qty'][$item->id] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $left = $item->quantity - $this->credited($item->id);
                if ($qty > $left) {
                    throw ValidationException::withMessages(["qty.{$item->id}" => "Only {$left} × {$item->name} can still be credited."]);
                }
                $lines[] = [
                    'invoice_item_id' => $item->id, 'product_id' => $item->product_id, 'sku_code' => $item->sku_code, 'name' => $item->name,
                    'description' => $item->description, 'hsn_sac' => $item->hsn_sac, 'quantity' => $qty, 'unit_price' => $item->unit_price,
                    'gst_rate' => $item->gst_rate,
                ];
            }
            if (! $lines) {
                throw ValidationException::withMessages(['qty' => 'Enter a quantity for at least one line.']);
            }
        } else {
            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Enter the taxable amount of the adjustment.']);
            }
            $lines[] = [
                'invoice_item_id' => null, 'product_id' => null, 'sku_code' => null,
                'name' => $data['description'] ?: ($type === 'debit' ? 'Additional charge' : 'Value adjustment'),
                'description' => 'Against invoice '.$invoice->invoice_number, 'hsn_sac' => $data['hsn_sac'] ?? $invoice->items->first()?->hsn_sac,
                'quantity' => 1, 'unit_price' => $amount, 'gst_rate' => (float) ($data['gst_rate'] ?? 18),
            ];
        }

        // A credit note can never exceed what is still open on the invoice in value.
        $calc = $this->docs->calculate(array_map(fn ($l) => collect($l)->only(['quantity', 'unit_price', 'gst_rate', 'hsn_sac'])->all(), $lines), $invoice->sellerState, $invoice->billingState);
        if ($type === 'credit') {
            $alreadyCredited = (float) $invoice->adjustmentNotes()->where('type', 'credit')->sum('grand_total');
            if ($calc['grand_total'] + $alreadyCredited > (float) $invoice->grand_total + 1) {
                throw ValidationException::withMessages(['amount' => 'Total credit would exceed the invoice value of '.India::money($invoice->grand_total).'.']);
            }
        }

        return DB::transaction(function () use ($invoice, $type, $data, $lines, $calc) {
            $note = CreditNote::create([
                'type' => $type,
                'invoice_id' => $invoice->id,
                'account_id' => $invoice->account_id,
                'note_date' => today(),
                'reason' => $data['reason'],
                'restock' => $type === 'credit' && ($data['mode'] ?? 'items') === 'items' && ! empty($data['restock']),
                'status' => 'draft',
                'assigned_user_id' => $invoice->assigned_user_id,
                'distributor_id' => $invoice->distributor_id,
                'territory_state_id' => $invoice->territory_state_id,
            ] + $this->docs->totals($calc));

            foreach ($lines as $n => $line) {
                $row = $calc['lines'][$n];
                $note->items()->create($line + [
                    'taxable_value' => $row['taxable_value'], 'cgst' => $row['cgst'], 'sgst' => $row['sgst'], 'igst' => $row['igst'], 'line_total' => $row['line_total'],
                ]);
            }

            return $note;
        });
    }

    /**
     * @param  array<int, array<int, string>>  $returnSerials  credit_note_item_id => serials coming back
     */
    public function finalize(CreditNote $note, User $user, ?StockLocation $restockTo = null, array $returnSerials = []): CreditNote
    {
        if (! $note->isDraft()) {
            throw ValidationException::withMessages(['note' => 'This note is already finalised.']);
        }
        $note->loadMissing('items.invoiceItem', 'invoice.sellerState', 'invoice.billingState', 'invoice.lead', 'invoice.distributor', 'invoice.billingState');
        $invoice = $note->invoice;

        if ($note->restock) {
            $restockTo ??= StockLocation::central();
            foreach ($note->items as $line) {
                $product = $line->product_id ? Product::find($line->product_id) : null;
                if ($product?->requires_serial) {
                    $serials = array_values(array_unique(array_map([SerialNumber::class, 'normalize'], array_filter($returnSerials[$line->id] ?? []))));
                    // Serials billed on this invoice, or (invoice raised before dispatch) shipped on the same order.
                    $valid = SerialNumber::whereIn('serial', $serials)->where('product_id', $product->id)->where('status', 'dispatched')
                        ->where(fn ($q) => $q->where('invoice_id', $invoice->id)
                            ->orWhereHas('dispatch', fn ($d) => $d->where('sales_order_id', $invoice->sales_order_id)))
                        ->count();
                    if (count($serials) !== $line->quantity || $valid !== $line->quantity) {
                        throw ValidationException::withMessages(["serials.{$line->id}" => "Enter the {$line->quantity} returned serial number(s) of {$line->name} from invoice {$invoice->invoice_number}."]);
                    }
                }
            }
        }

        DB::transaction(function () use ($note, $user, $invoice, $restockTo, $returnSerials) {
            $prefix = $this->docs->seriesPrefix($note->type === 'debit' ? 'DN' : 'CN', $invoice->distributor);
            $number = Sequence::document($prefix, India::fyCode($note->note_date));
            $note->note_number = $number;

            if ($note->restock) {
                foreach ($note->items as $line) {
                    if (! $line->product_id || ! ($product = Product::find($line->product_id)) || $product->crm_type === 'service') {
                        continue;
                    }
                    $serials = $product->requires_serial
                        ? array_values(array_unique(array_map([SerialNumber::class, 'normalize'], array_filter($returnSerials[$line->id] ?? []))))
                        : [];
                    $this->stock->change($product, $restockTo, $line->quantity);
                    if ($serials) {
                        SerialNumber::whereIn('serial', $serials)->update([
                            'status' => 'in_stock', 'stock_location_id' => $restockTo->id, 'account_id' => null,
                            'warranty_start' => null, 'warranty_end' => null, 'distributor_id' => $restockTo->distributor_id,
                        ]);
                    }
                    StockMovement::create([
                        'type' => 'return', 'product_id' => $product->id, 'to_location_id' => $restockTo->id, 'quantity' => $line->quantity,
                        'reference' => $number.' / '.$invoice->invoice_number, 'serials' => $serials ?: null, 'created_by' => $user->id,
                    ]);
                }
            }

            $calc = $this->docs->calculate($note->items->map(fn ($i) => [
                'quantity' => $i->quantity, 'unit_price' => $i->unit_price, 'gst_rate' => $i->gst_rate, 'hsn_sac' => $i->hsn_sac,
            ])->all(), $invoice->sellerState, $invoice->billingState);

            $snapshot = $this->docs->snapshot(
                $note->type === 'debit' ? 'DEBIT NOTE' : 'CREDIT NOTE',
                $number,
                [
                    'Date' => $note->note_date->format('d M Y'),
                    'Against invoice' => $invoice->invoice_number.' dt. '.$invoice->invoice_date->format('d M Y'),
                    'Place of supply' => $invoice->billingState ? $invoice->billingState->name.' ('.$invoice->billingState->gst_code.')' : null,
                    'Reason' => $note->reason,
                ],
                $this->docs->seller($invoice->distributor, $invoice->sellerState),
                $this->docs->buyer($invoice, $invoice->lead?->contact_name, $invoice->lead?->mobile, $invoice->lead?->email),
                $invoice->tax_type,
                $note->items->map(fn ($i) => $i->only(['sku_code', 'name', 'description', 'hsn_sac', 'quantity', 'unit_price', 'taxable_value', 'gst_rate', 'cgst', 'sgst', 'igst', 'line_total']))->all(),
                $calc,
            );

            $note->forceFill(['status' => 'finalized', 'finalized_at' => now(), 'finalized_by' => $user->id, 'snapshot' => $snapshot])->save();
            $note->forceFill(['pdf_path' => $this->docs->store($snapshot, 'notes', $note->fileName())])->saveQuietly();

            LeadActivity::create([
                'lead_id' => $invoice->lead_id, 'type' => 'system',
                'outcome' => $note->typeLabel().' '.$number.' against '.$invoice->invoice_number.' — '.India::money($note->grand_total),
                'body' => $note->reason,
            ]);
            AuditLog::record('credit_note.finalized', $note, [], ['number' => $number, 'invoice' => $invoice->invoice_number], $note->reason);
        });

        $invoice->recalculate();

        return $note->refresh();
    }

    public function deleteDraft(CreditNote $note): void
    {
        if (! $note->isDraft()) {
            throw ValidationException::withMessages(['note' => 'Finalised notes cannot be deleted.']);
        }
        $note->items()->delete();
        $note->delete();
    }
}
