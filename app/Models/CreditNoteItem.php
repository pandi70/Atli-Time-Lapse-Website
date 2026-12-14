<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNoteItem extends Model
{
    protected $fillable = [
        'credit_note_id', 'invoice_item_id', 'product_id', 'sku_code', 'name', 'description', 'hsn_sac', 'quantity',
        'unit_price', 'gst_rate', 'taxable_value', 'cgst', 'sgst', 'igst', 'line_total',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2', 'gst_rate' => 'decimal:2', 'taxable_value' => 'decimal:2',
        'cgst' => 'decimal:2', 'sgst' => 'decimal:2', 'igst' => 'decimal:2', 'line_total' => 'decimal:2',
    ];

    public function note(): BelongsTo
    {
        return $this->belongsTo(CreditNote::class, 'credit_note_id');
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }
}
