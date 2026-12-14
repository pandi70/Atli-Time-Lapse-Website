<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * State distributor (FR-2P-1.1). Built in Phase 1 so routing works; activated in Phase 2.
 */
class Distributor extends Model
{
    use Auditable;

    public const STATUSES = ['active' => 'Active', 'suspended' => 'Suspended'];

    public const BILLING_MODES = ['direct' => 'Direct billing', 'commission' => 'Commission model'];

    protected $fillable = [
        'company_name', 'legal_name', 'gstin', 'billing_state_id', 'contact_name', 'email', 'phone',
        'status', 'billing_mode', 'logo_path', 'bank_details',
    ];

    public function billingState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'billing_state_id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(DistributorState::class);
    }

    /** States this distributor actively manages. */
    public function states(): BelongsToMany
    {
        return $this->belongsToMany(State::class, 'distributor_states')->wherePivot('is_active', true);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
