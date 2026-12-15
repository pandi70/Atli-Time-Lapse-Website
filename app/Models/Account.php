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
        'status', 'possible_duplicate', 'merged_into_id', 'credit_limit', 'payment_terms',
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
