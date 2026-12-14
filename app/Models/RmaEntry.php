<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** RMA log entry for a serial (FR-2P-5.3 lifecycle). */
class RmaEntry extends Model
{
    public const STATUSES = [
        'open' => 'Open', 'in_repair' => 'In repair', 'repaired' => 'Repaired & returned', 'replaced' => 'Replaced',
        'rejected' => 'Rejected (not covered)', 'closed' => 'Closed',
    ];

    protected $fillable = [
        'rma_number', 'serial_number_id', 'account_id', 'received_date', 'issue', 'under_warranty', 'status',
        'resolution', 'replacement_serial_id', 'closed_at', 'created_by',
    ];

    protected $casts = ['received_date' => 'date', 'closed_at' => 'datetime', 'under_warranty' => 'boolean'];

    public function serial(): BelongsTo
    {
        return $this->belongsTo(SerialNumber::class, 'serial_number_id');
    }

    public function replacement(): BelongsTo
    {
        return $this->belongsTo(SerialNumber::class, 'replacement_serial_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['open', 'in_repair'], true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
