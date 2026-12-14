<?php

namespace App\Models;

use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Delivery challan: stock-out with bound serials and manual courier details (FR-2P-5.2). */
class Dispatch extends Model
{
    use HasOwnership;

    protected $fillable = [
        'challan_number', 'sales_order_id', 'stock_location_id', 'dispatch_date', 'courier_name', 'awb_number',
        'shipping_address', 'notes', 'snapshot',
    ];

    protected $casts = ['dispatch_date' => 'date', 'snapshot' => 'array'];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'stock_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DispatchItem::class);
    }

    public function serials(): HasMany
    {
        return $this->hasMany(SerialNumber::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function fileName(): string
    {
        return str_replace('/', '-', $this->challan_number).'.pdf';
    }

    public function isFullyInvoiced(): bool
    {
        return $this->items->every(fn (DispatchItem $i) => $i->invoiced_qty >= $i->quantity);
    }
}
