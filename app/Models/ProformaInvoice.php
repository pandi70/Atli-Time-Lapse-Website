<?php

namespace App\Models;

use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** FR-2P-3.2: advance-payment request. Never posts to GST ledgers. */
class ProformaInvoice extends Model
{
    use HasOwnership;

    protected $fillable = [
        'pi_number', 'lead_id', 'sales_order_id', 'quote_id', 'account_id', 'issue_date', 'valid_until', 'status',
        'advance_percent', 'amount_requested', 'taxable_total', 'cgst_total', 'sgst_total', 'igst_total', 'round_off',
        'grand_total', 'snapshot', 'pdf_path',
    ];

    protected $casts = [
        'issue_date' => 'date', 'valid_until' => 'date', 'snapshot' => 'array',
        'grand_total' => 'decimal:2', 'amount_requested' => 'decimal:2', 'advance_percent' => 'decimal:2',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function fileName(): string
    {
        return str_replace('/', '-', $this->pi_number).'.pdf';
    }
}
