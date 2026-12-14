<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Crm\India;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    use Auditable;

    protected $fillable = ['account_id', 'name', 'mobile', 'email', 'designation', 'is_primary', 'is_active'];

    protected $casts = ['is_primary' => 'boolean', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (self $contact) {
            $contact->mobile = India::normalizeMobile($contact->mobile);
            $contact->email = India::normalizeEmail($contact->email);
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}
