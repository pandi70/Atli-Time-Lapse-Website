<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Crm\India;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Customer company (FR-3.1). Edited, merged or deactivated only by Central Admin (FR-3.3).
 */
class Account extends Model
{
    use Auditable;

    public const STATUSES = [
        'unverified' => 'Unverified',
        'verified' => 'Verified',
        'active_customer' => 'Active Customer',
        'inactive' => 'Inactive',
    ];

    protected $fillable = [
        'name', 'gstin', 'billing_address', 'shipping_address', 'state_id', 'city', 'pincode', 'industry',
        'status', 'possible_duplicate', 'merged_into_id', 'credit_limit', 'payment_terms', 'payment_terms_days', 'shipping_state_id',
    ];

    protected $casts = ['possible_duplicate' => 'boolean', 'credit_limit' => 'decimal:2'];

    protected static function booted(): void
    {
        static::saving(function (self $account) {
            $account->normalized_name = India::normalizeCompany($account->name);
            $account->gstin = India::normalizeGstin($account->gstin);
        });
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class)->orderByDesc('is_primary')->orderBy('name');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function shippingState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'shipping_state_id');
    }

    public function creditTermsDays(): int
    {
        return (int) ($this->payment_terms_days ?? config('erp.default_payment_terms_days'));
    }

    /** Finalised invoice balances still to collect (used for the credit-limit check). */
    public function outstanding(): float
    {
        return round((float) $this->invoices()->where('status', 'finalized')->sum('balance_due'), 2);
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    public function primaryContact(): ?Contact
    {
        return $this->contacts->firstWhere('is_primary', true) ?? $this->contacts->first();
    }

    /** One-line billing address including city, state and pincode. */
    public function fullBillingAddress(): string
    {
        return collect([$this->billing_address, $this->city, $this->state?->name, $this->pincode])->filter()->implode(', ');
    }
}
