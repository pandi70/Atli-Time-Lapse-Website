<?php

namespace App\Models;

use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** SRS §5.7: one WhatsApp Business API message, in or out, with its delivery status. */
class WhatsappMessage extends Model
{
    use HasOwnership;

    public const STATUS_COLORS = [
        'queued' => 'badge-gray', 'sent' => 'badge-blue', 'delivered' => 'badge-blue', 'read' => 'badge-green',
        'failed' => 'badge-red', 'received' => 'badge-purple',
    ];

    protected $fillable = [
        'lead_id', 'direction', 'wa_id', 'wamid', 'kind', 'template', 'body', 'payload', 'media_name', 'media_path',
        'status', 'error', 'context', 'related_type', 'related_id', 'user_id', 'sent_at', 'delivered_at', 'read_at',
    ];

    protected $casts = [
        'payload' => 'array', 'sent_at' => 'datetime', 'delivered_at' => 'datetime', 'read_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeUnmatched(Builder $query): Builder
    {
        return $query->where('direction', 'in')->whereNull('lead_id');
    }

    public function isInbound(): bool
    {
        return $this->direction === 'in';
    }

    public function statusColor(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'badge-gray';
    }

    /** +91 98765 43210 */
    public function displayNumber(): string
    {
        $n = $this->wa_id;

        return strlen($n) === 12 && str_starts_with($n, '91') ? '+91 '.substr($n, 2, 5).' '.substr($n, 7) : '+'.$n;
    }
}
