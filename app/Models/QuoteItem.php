<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteItem extends Model
{
    protected $fillable = [
        'quote_id', 'product_id', 'position', 'sku_code', 'name', 'description', 'hsn_sac', 'quantity', 'unit_price',
        'list_price', 'floor_price', 'discount_type', 'discount_value', 'net_unit_price', 'taxable_value', 'gst_rate',
        'cgst', 'sgst', 'igst', 'line_total', 'is_below_floor',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2', 'list_price' => 'decimal:2', 'floor_price' => 'decimal:2',
        'discount_value' => 'decimal:2', 'net_unit_price' => 'decimal:2', 'taxable_value' => 'decimal:2',
        'gst_rate' => 'decimal:2', 'cgst' => 'decimal:2', 'sgst' => 'decimal:2', 'igst' => 'decimal:2',
        'line_total' => 'decimal:2', 'is_below_floor' => 'boolean',
    ];

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
