<?php

namespace App\Support\Crm;

use App\Models\Distributor;
use App\Models\DistributorState;
use App\Models\State;

/**
 * FR-2.1: resolve the territory for a state. An active distributor mapped to the state
 * owns the lead; otherwise it routes to Central Admin (the Phase 1 default for every state).
 */
class Territory
{
    public static function distributorFor(?State $state): ?Distributor
    {
        if (! $state) {
            return null;
        }

        $mapping = DistributorState::with('distributor')
            ->where('state_id', $state->id)
            ->where('is_active', true)
            ->first();

        return $mapping?->distributor?->isActive() ? $mapping->distributor : null;
    }
}
