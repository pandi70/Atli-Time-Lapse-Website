<?php

namespace App\Models;

use App\Support\Crm\Rbac;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Central Warehouse (Chennai) and distributor stock points (FR-2P-5.1). */
class StockLocation extends Model
{
    protected $fillable = ['code', 'name', 'type', 'distributor_id', 'state_id', 'address', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->hasRole(Rbac::DISTRIBUTOR)) {
            return $query->where('distributor_id', $user->distributor_id ?? 0);
        }

        return $query;
    }

    public static function central(): self
    {
        $cfg = config('erp.central_warehouse');

        return static::firstOrCreate(['code' => $cfg['code']], [
            'name' => $cfg['name'], 'type' => 'warehouse', 'state_id' => State::byCode('33')?->id,
        ]);
    }

    public static function forDistributor(Distributor $distributor): self
    {
        return static::firstOrCreate(['distributor_id' => $distributor->id, 'type' => 'distributor'], [
            'code' => 'D'.$distributor->id.'-STK',
            'name' => $distributor->company_name.' stock',
            'state_id' => $distributor->billing_state_id,
        ]);
    }
}
