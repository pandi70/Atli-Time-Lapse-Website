<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistributorState extends Model
{
    protected $fillable = ['distributor_id', 'state_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        // One ACTIVE distributor per state, enforced by the unique active_state_id column.
        static::saving(fn (self $mapping) => $mapping->active_state_id = $mapping->is_active ? $mapping->state_id : null);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }
}
