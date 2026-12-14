<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderItem extends Model
{
    protected $fillable = [
        'sales_order_id', 'product_id', 'sku_code', 'name', 'description', 'hsn_sac', 'quantity', 'unit_price', 'gst_rate',
        'taxable_value', 'cgst', 'sgst', 'igst', 'line_total', 'requires_serial', 'warranty_months',
        'dispatched_qty', 'invoiced_qty', 'sort_order',
    ];

    protected $casts = [
        'requires_serial' => 'boolean', 'unit_price' => 'decimal:2', 'gst_rate' => 'decimal:2',
        'taxable_value' => 'decimal:2', 'line_total' => 'decimal:2',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Physical goods move through stock; services and free-text lines do not. */
    public function isStockItem(): bool
    {
        return $this->product_id !== null && ($this->product?->crm_type ?? 'camera') !== 'service';
    }

    public function toDispatch(): int
    {
        return $this->isStockItem() ? max(0, $this->quantity - $this->dispatched_qty) : 0;
    }

    public function toInvoice(): int
    {
        return max(0, $this->quantity - $this->invoiced_qty);
    }
}
