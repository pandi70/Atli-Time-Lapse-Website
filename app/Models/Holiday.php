<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = ['date', 'name'];

    protected $casts = ['date' => 'date'];

    /** @return array<string, true> 'Y-m-d' => true, cached for the request */
    public static function dateSet(): array
    {
        return once(fn () => static::pluck('date')->mapWithKeys(fn ($date) => [$date->format('Y-m-d') => true])->all());
    }
}
