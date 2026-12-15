<?php

namespace App\Models;

use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Every email in or out of the CRM. Inbound rows with no lead form the Unmatched queue (FR-7.3).
 */
class LeadEmail extends Model
{
    use HasOwnership;

    protected $fillable = [
        'lead_id', 'user_id', 'direction', 'kind', 'message_id', 'in_reply_to', 'references', 'from_email', 'from_name',
        'to', 'cc', 'bcc', 'subject', 'body_html', 'body_text', 'attachments', 'status', 'error', 'matched_by', 'is_read',
        'quote_id', 'sent_at',
    ];

    protected $casts = [
        'to' => 'array', 'cc' => 'array', 'bcc' => 'array', 'attachments' => 'array',
        'is_read' => 'boolean', 'sent_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeFinanceVisible(Builder $query): Builder
    {
        return $query->whereHas('lead', fn ($q) => $q->where('stage', \App\Support\Crm\Pipeline::WON));
    }

    public function scopeUnmatched(Builder $query): Builder
    {
        return $query->where('direction', 'in')->whereNull('lead_id')->where('status', 'received');
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'sent', 'received' => 'badge-green',
            'queued' => 'badge-yellow',
            'failed', 'bounced' => 'badge-red',
            default => 'badge-gray',
        };
    }

    public function preview(int $length = 200): string
    {
        $text = $this->body_text ?: strip_tags((string) $this->body_html);

        return \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $text)), $length);
    }
}
