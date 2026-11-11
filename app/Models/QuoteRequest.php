<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteRequest extends Model
{
    protected $fillable = [
        'first_name',
        'last_name',
        'business_email',
        'company_name',
        'product_id',
        'quantity',
        'country',
        'city',
        'postal_code',
        'requirements',
        'status',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
