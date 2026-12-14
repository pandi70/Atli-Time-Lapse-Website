<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseOrder extends Model
{
    use Auditable, HasOwnership;

    protected $fillable = [
        'lead_id', 'quote_id', 'account_id', 'po_number', 'po_date', 'po_value', 'quote_value', 'variance',
        'variance_note', 'file_path', 'file_name', 'billing_gstin', 'shipping_address',
    ];

    protected $casts = [
        'po_date' => 'date', 'po_value' => 'decimal:2', 'quote_value' => 'decimal:2', 'variance' => 'decimal:2',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function salesOrder(): HasOne
    {
        return $this->hasOne(SalesOrder::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
