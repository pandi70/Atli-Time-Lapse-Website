<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasOwnership;
use App\Support\Crm\Pipeline;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    use Auditable, HasOwnership;

    protected array $auditExclude = ['snapshot', 'terms_diff', 'pdf_path'];

    public const STATUSES = [
        'draft' => ['Draft', 'badge-yellow'],
        'sent' => ['Sent', 'badge-blue'],
        'superseded' => ['Superseded', 'badge-gray'],
        'accepted' => ['Accepted', 'badge-green'],
    ];

    public function scopeFinanceVisible(Builder $query): Builder
    {
        return $query->whereHas('lead', fn ($q) => $q->where('stage', Pipeline::WON));
    }

    protected $fillable = [
        'lead_id', 'account_id', 'contact_id', 'quote_number', 'version', 'status', 'is_active', 'issue_date', 'valid_until',
        'buyer_name', 'buyer_gstin', 'billing_address', 'billing_state_id', 'shipping_address', 'shipping_state_id',
        'seller_state_id', 'tax_type', 'discount_type', 'discount_value', 'subtotal', 'discount_total', 'taxable_total',
        'cgst_total', 'sgst_total', 'igst_total', 'round_off', 'grand_total', 'terms', 'terms_hash',
        'is_non_standard_terms', 'is_below_floor_price', 'has_zero_price', 'terms_diff', 'deviation_confirmed_note',
        'approval_status', 'approved_by', 'approved_at', 'approval_remarks', 'attachment_settings', 'notes',
        'snapshot', 'pdf_path', 'sent_at', 'sent_by', 'approval_requested_by', 'approval_requested_at', 'pending_email',
    ];

    protected $casts = [
        'pending_email' => 'array',
        'approval_requested_at' => 'datetime',
        'is_active' => 'boolean',
        'issue_date' => 'date',
        'valid_until' => 'date',
        'discount_value' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'taxable_total' => 'decimal:2',
        'cgst_total' => 'decimal:2',
        'sgst_total' => 'decimal:2',
        'igst_total' => 'decimal:2',
        'round_off' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'is_non_standard_terms' => 'boolean',
        'is_below_floor_price' => 'boolean',
        'has_zero_price' => 'boolean',
        'terms_diff' => 'array',
        'attachment_settings' => 'array',
        'snapshot' => 'array',
        'approved_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approval_requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPendingApproval(): bool
    {
        return $this->approval_status === 'pending_approval';
    }

    /** Floor-price variance per line, for the approval screen and alert (FR-2P-2.2). */
    public function floorVariance(): array
    {
        return $this->items->filter(fn ($i) => $i->floor_price !== null && (float) $i->net_unit_price < (float) $i->floor_price)
            ->map(fn ($i) => [
                'name' => $i->name,
                'quantity' => (int) $i->quantity,
                'net' => (float) $i->net_unit_price,
                'floor' => (float) $i->floor_price,
                'variance' => round((float) $i->net_unit_price - (float) $i->floor_price, 2),
                'percent' => (float) $i->floor_price > 0 ? round(((float) $i->net_unit_price - (float) $i->floor_price) / (float) $i->floor_price * 100, 1) : null,
                'total_shortfall' => round(((float) $i->floor_price - (float) $i->net_unit_price) * (int) $i->quantity, 2),
            ])->values()->all();
    }

    public function proformas(): HasMany
    {
        return $this->hasMany(ProformaInvoice::class)->latest('id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('position');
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

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function label(): string
    {
        return $this->quote_number.'-v'.$this->version;
    }

    public function fileName(): string
    {
        return $this->label().'.pdf';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isLocked(): bool
    {
        return ! $this->isDraft();
    }

    public function isExpired(): bool
    {
        return $this->valid_until && $this->valid_until->endOfDay()->isPast();
    }

    public function hasDeviation(): bool
    {
        return $this->is_non_standard_terms || $this->is_below_floor_price || $this->has_zero_price;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status][1] ?? 'badge-gray';
    }
}
