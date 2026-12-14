<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** FR-2P-3.3: GST tax invoice. Numbered gap-free and frozen when finalised; never deleted after that. */
class Invoice extends Model
{
    use Auditable, HasOwnership;

    protected array $auditExclude = ['snapshot', 'pdf_path', 'lock_version', 'last_exported_at', 'amount_paid', 'balance_due', 'credit_total'];

    public const PAYMENT_STATUSES = [
        'unpaid' => ['Unpaid', 'badge-yellow'],
        'partially_paid' => ['Partially paid', 'badge-blue'],
        'paid' => ['Paid', 'badge-green'],
        'overdue' => ['Overdue', 'badge-red'],
    ];

    protected $fillable = [
        'invoice_number', 'sales_order_id', 'dispatch_id', 'lead_id', 'account_id', 'status', 'payment_status',
        'invoice_date', 'due_date', 'buyer_name', 'buyer_gstin', 'billing_address', 'billing_state_id', 'shipping_address',
        'shipping_state_id', 'seller_state_id', 'tax_type', 'reverse_charge', 'irn', 'ack_number', 'ack_date', 'eway_bill_number',
        'taxable_total', 'cgst_total', 'sgst_total', 'igst_total', 'round_off', 'grand_total', 'amount_paid', 'credit_total',
        'balance_due', 'notes', 'snapshot', 'pdf_path', 'finalized_at', 'finalized_by', 'last_exported_at', 'lock_version',
    ];

    protected $casts = [
        'invoice_date' => 'date', 'due_date' => 'date', 'ack_date' => 'datetime', 'finalized_at' => 'datetime',
        'last_exported_at' => 'datetime', 'reverse_charge' => 'boolean', 'snapshot' => 'array',
        'taxable_total' => 'decimal:2', 'cgst_total' => 'decimal:2', 'sgst_total' => 'decimal:2', 'igst_total' => 'decimal:2',
        'round_off' => 'decimal:2', 'grand_total' => 'decimal:2', 'amount_paid' => 'decimal:2', 'credit_total' => 'decimal:2',
        'balance_due' => 'decimal:2',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function dispatch(): BelongsTo
    {
        return $this->belongsTo(Dispatch::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function billingState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'billing_state_id');
    }

    public function shippingState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'shipping_state_id');
    }

    public function sellerState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'seller_state_id');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('payment_date');
    }

    public function adjustmentNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isFinal(): bool
    {
        return $this->status === 'finalized';
    }

    public function label(): string
    {
        return $this->invoice_number ?? 'Draft #'.$this->id;
    }

    public function fileName(): string
    {
        return str_replace(['/', ' ', '#'], ['-', '-', ''], $this->label()).'.pdf';
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status][0] ?? $this->payment_status;
    }

    public function paymentColor(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status][1] ?? 'badge-gray';
    }

    public function daysOutstanding(): int
    {
        return max(0, (int) $this->invoice_date->copy()->startOfDay()->diffInDays(today(), false));
    }

    /** Paid / balance / status from payments and finalised credit & debit notes (FR-2P-4.2). */
    public function recalculate(): void
    {
        if (! $this->isFinal()) {
            return;
        }

        $paid = round((float) $this->payments()->sum('amount'), 2);
        $notes = $this->adjustmentNotes()->where('status', 'finalized')->get();
        $credit = round((float) $notes->where('type', 'credit')->sum('grand_total') - (float) $notes->where('type', 'debit')->sum('grand_total'), 2);
        $balance = round((float) $this->grand_total - $credit - $paid, 2);

        $status = match (true) {
            $balance <= 0.5 => 'paid',
            $this->due_date !== null && $this->due_date->lt(today()) => 'overdue',
            $paid > 0 => 'partially_paid',
            default => 'unpaid',
        };

        $this->forceFill([
            'amount_paid' => $paid, 'credit_total' => $credit, 'balance_due' => max(0, $balance), 'payment_status' => $status,
        ])->saveQuietly();
    }
}
