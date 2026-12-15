<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Support\Crm\Rbac;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'distributor_id', 'is_active'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'notifications_cleared_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /**
     * Checks a 6-digit app code (refusing a replay of the same 30-second step) or a single-use
     * recovery code, which is consumed. Saves the user when it matches.
     */
    public function verifyTwoFactor(string $code): bool
    {
        if (! filled($this->two_factor_secret)) {
            return false;
        }
        $counter = \App\Support\Security\Totp::verify($this->two_factor_secret, $code);
        if ($counter !== null && ($this->two_factor_last_counter === null || $counter > (int) $this->two_factor_last_counter)) {
            $this->forceFill(['two_factor_last_counter' => $counter])->save();

            return true;
        }

        $code = strtoupper(trim($code));
        $codes = $this->two_factor_recovery_codes ?? [];
        $index = array_search($code, $codes, true);
        if ($code !== '' && $index !== false && $this->hasTwoFactor()) {
            unset($codes[$index]);
            $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

            return true;
        }

        return false;
    }

    /** @return list<string> */
    public static function newRecoveryCodes(): array
    {
        return collect(range(1, 8))->map(fn () => strtoupper(\Illuminate\Support\Str::random(5).'-'.\Illuminate\Support\Str::random(5)))->all();
    }

    public function isCentralAdmin(): bool
    {
        return $this->hasRole(Rbac::CENTRAL_ADMIN);
    }

    public function roleLabel(): string
    {
        $role = $this->getRoleNames()->first();

        return $role ? (Rbac::ROLES[$role] ?? $role) : 'No role';
    }
}
