<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Credit or debit note against a finalised tax invoice (FR-2P-3.3). */
class CreditNote extends Model
{
    use Auditable, HasOwnership;

    protected array $auditExclude = ['snapshot', 'pdf_path', 'last_exported_at'];

    protected $fillable = [
        'note_number', 'type', 'invoice_id', 'account_id', 'note_date', 'reason', 'restock', 'status',
        'taxable_total', 'cgst_total', 'sgst_total', 'igst_total', 'round_off', 'grand_total', 'snapshot', 'pdf_path',
        'finalized_at', 'finalized_by', 'last_exported_at',
    ];

    protected $casts = [
        'note_date' => 'date', 'finalized_at' => 'datetime', 'last_exported_at' => 'datetime', 'restock' => 'boolean',
        'snapshot' => 'array', 'grand_total' => 'decimal:2', 'taxable_total' => 'decimal:2',
        'cgst_total' => 'decimal:2', 'sgst_total' => 'decimal:2', 'igst_total' => 'decimal:2', 'round_off' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CreditNoteItem::class);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function typeLabel(): string
    {
        return $this->type === 'debit' ? 'Debit note' : 'Credit note';
    }

    public function label(): string
    {
        return $this->note_number ?? 'Draft '.strtolower($this->typeLabel()).' #'.$this->id;
    }

    public function fileName(): string
    {
        return str_replace(['/', ' ', '#'], ['-', '-', ''], $this->label()).'.pdf';
    }
}
