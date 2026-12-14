<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** FR-2P-4.1: advance / milestone / final / TDS receipts. */
class Payment extends Model
{
    use Auditable, HasOwnership;

    protected array $auditExclude = ['last_exported_at'];

    public const KINDS = ['advance' => 'Advance', 'milestone' => 'Milestone', 'final' => 'Final balance', 'tds' => 'TDS deducted'];

    protected $fillable = [
        'receipt_number', 'account_id', 'lead_id', 'sales_order_id', 'invoice_id', 'proforma_invoice_id', 'kind', 'amount',
        'payment_date', 'mode', 'reference', 'attachment_path', 'attachment_name', 'notes', 'last_exported_at',
    ];

    protected $casts = ['payment_date' => 'date', 'amount' => 'decimal:2', 'last_exported_at' => 'datetime'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function proforma(): BelongsTo
    {
        return $this->belongsTo(ProformaInvoice::class, 'proforma_invoice_id');
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    public function fileName(): string
    {
        return str_replace('/', '-', $this->receipt_number).'.pdf';
    }

    public function payerName(): string
    {
        return $this->invoice?->buyer_name ?? $this->salesOrder?->buyer_name ?? $this->account?->name ?? $this->lead?->company_name ?? '—';
    }
}
