<?php

namespace App\Models;

use App\Support\Crm\Rbac;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Camera serial lifecycle: Inward → Location → Customer → Invoice → Warranty → RMA (FR-2P-5.3). */
class SerialNumber extends Model
{
    public const STATUSES = [
        'in_stock' => ['In stock', 'badge-blue'],
        'dispatched' => ['With customer', 'badge-green'],
        'returned' => ['Returned', 'badge-yellow'],
        'rma' => ['In RMA', 'badge-purple'],
        'scrapped' => ['Scrapped', 'badge-gray'],
    ];

    protected $fillable = [
        'product_id', 'serial', 'status', 'stock_location_id', 'account_id', 'sales_order_id', 'dispatch_id', 'invoice_id',
        'inward_date', 'inward_reference', 'warranty_start', 'warranty_end', 'distributor_id',
    ];

    protected $casts = ['inward_date' => 'date', 'warranty_start' => 'date', 'warranty_end' => 'date'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'stock_location_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function dispatch(): BelongsTo
    {
        return $this->belongsTo(Dispatch::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function rmas(): HasMany
    {
        return $this->hasMany(RmaEntry::class)->latest('received_date');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status][1] ?? 'badge-gray';
    }

    public function warrantyActive(): bool
    {
        return $this->warranty_end !== null && $this->warranty_end->gte(today());
    }

    public static function normalize(string $serial): string
    {
        return strtoupper(preg_replace('/\s+/', '', $serial));
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->hasRole(Rbac::DISTRIBUTOR)) {
            $locations = StockLocation::where('distributor_id', $user->distributor_id ?? 0)->pluck('id')->all();

            return $query->where(fn ($q) => $q->where('distributor_id', $user->distributor_id ?? 0)->orWhereIn('stock_location_id', $locations ?: [0]));
        }

        return $query;
    }
}
