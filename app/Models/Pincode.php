<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pincode extends Model
{
    public $timestamps = false;

    protected $fillable = ['pincode', 'office_name', 'city', 'district', 'state_id'];

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }
}
