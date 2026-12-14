<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class State extends Model
{
    protected $fillable = ['name', 'gst_code', 'is_union_territory'];

    protected $casts = ['is_union_territory' => 'boolean'];

    /** All states, cached for the request, ordered by name. */
    public static function options(): Collection
    {
        return once(fn () => static::orderBy('name')->get());
    }

    public static function byCode(?string $code): ?self
    {
        return $code ? static::options()->firstWhere('gst_code', str_pad($code, 2, '0', STR_PAD_LEFT)) : null;
    }

    public function pincodes(): HasMany
    {
        return $this->hasMany(Pincode::class);
    }

    public function label(): string
    {
        return $this->name.' ('.$this->gst_code.')';
    }
}
