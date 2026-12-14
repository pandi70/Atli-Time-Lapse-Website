<?php

namespace App\Models\Concerns;

use App\Models\Distributor;
use App\Models\State;
use App\Models\User;
use App\Support\Crm\Rbac;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SRS §2.1 #1: assigned_user_id, distributor_id, created_by, territory_state_id on every
 * transactional record, plus the territory visibility rules used by Phase 2 roles (FR-2P-1.3).
 */
trait HasOwnership
{
    public static function bootHasOwnership(): void
    {
        static::creating(function ($model) {
            if (! $model->created_by && auth()->id()) {
                $model->created_by = auth()->id();
            }
        });
    }

    public function initializeHasOwnership(): void
    {
        $this->mergeFillable(['assigned_user_id', 'distributor_id', 'created_by', 'territory_state_id']);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function territoryState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'territory_state_id');
    }

    /** Records this user may see (Central Admin: all India). */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        $table = $this->getTable();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->hasRole(Rbac::CENTRAL_ADMIN)) {
            return $query;
        }
        if ($user->hasRole(Rbac::DISTRIBUTOR)) {
            $stateIds = $user->distributor?->states()->pluck('states.id')->all() ?? [];

            return $query->where(fn ($q) => $q
                ->where("$table.distributor_id", $user->distributor_id ?? 0)
                ->orWhere("$table.assigned_user_id", $user->id)
                ->orWhereIn("$table.territory_state_id", $stateIds ?: [0]));
        }
        if ($user->hasRole(Rbac::INTERNAL_SALES)) {
            return $query->whereNull("$table.distributor_id");
        }
        if ($user->hasRole(Rbac::FINANCE_OPS)) {
            // Finance/Ops: read-only on won deals (PO received onwards); all ERP documents.
            return method_exists($this, 'scopeFinanceVisible') ? $query->financeVisible() : $query;
        }

        return $query->whereRaw('1 = 0');
    }

    public function isVisibleTo(?User $user): bool
    {
        return static::query()->visibleTo($user)->whereKey($this->getKey())->exists();
    }
}
