<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** FR-2P-3.1: locked commercial copy of the accepted quote + customer PO. */
class SalesOrder extends Model
{
    use Auditable, HasOwnership;

    protected array $auditExclude = ['snapshot'];

    public const STATUSES = [
        'open' => ['Open', 'badge-blue'],
        'partial' => ['Partly fulfilled', 'badge-yellow'],
        'fulfilled' => ['Fulfilled', 'badge-green'],
        'cancelled' => ['Cancelled', 'badge-gray'],
    ];

    protected $fillable = [
        'so_number', 'lead_id', 'purchase_order_id', 'quote_id', 'account_id', 'order_date', 'status',
        'buyer_name', 'buyer_gstin', 'billing_address', 'billing_state_id', 'shipping_address', 'shipping_state_id',
        'seller_state_id', 'tax_type', 'delivery_terms', 'payment_terms',
        'taxable_total', 'cgst_total', 'sgst_total', 'igst_total', 'round_off', 'grand_total', 'snapshot', 'cancel_reason',
    ];

    protected $casts = [
        'order_date' => 'date', 'snapshot' => 'array',
        'taxable_total' => 'decimal:2', 'cgst_total' => 'decimal:2', 'sgst_total' => 'decimal:2', 'igst_total' => 'decimal:2',
        'round_off' => 'decimal:2', 'grand_total' => 'decimal:2',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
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

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class)->orderBy('sort_order');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('id');
    }

    public function proformas(): HasMany
    {
        return $this->hasMany(ProformaInvoice::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('payment_date');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status][1] ?? 'badge-gray';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /** open → partial → fulfilled, from dispatched and invoiced quantities. */
    public function refreshStatus(): void
    {
        if ($this->isCancelled()) {
            return;
        }

        $items = $this->items()->with('product')->get();
        $done = $items->every(fn (SalesOrderItem $i) => $i->invoiced_qty >= $i->quantity
            && (! $i->isStockItem() || $i->dispatched_qty >= $i->quantity));
        $started = $items->sum('dispatched_qty') + $items->sum('invoiced_qty') > 0;
        $status = $done ? 'fulfilled' : ($started ? 'partial' : 'open');

        if ($status !== $this->status) {
            $this->forceFill(['status' => $status])->save();
        }
    }
}
