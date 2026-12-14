<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id', 'sales_order_item_id', 'product_id', 'sku_code', 'name', 'description', 'hsn_sac', 'quantity',
        'unit_price', 'gst_rate', 'taxable_value', 'cgst', 'sgst', 'igst', 'line_total', 'serials',
    ];

    protected $casts = [
        'serials' => 'array', 'unit_price' => 'decimal:2', 'gst_rate' => 'decimal:2', 'taxable_value' => 'decimal:2',
        'cgst' => 'decimal:2', 'sgst' => 'decimal:2', 'igst' => 'decimal:2', 'line_total' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
