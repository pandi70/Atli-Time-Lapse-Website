<?php

namespace App\Models;

use App\Models\Concerns\HasOwnership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadActivity extends Model
{
    use HasOwnership;

    /** Types a user can log by hand (FR-7.4). */
    public const MANUAL_TYPES = [
        'call' => ['Phone call', 'fa-phone', '#2563eb'],
        'whatsapp' => ['WhatsApp chat', 'fa-whatsapp', '#16a34a'],
        'meeting' => ['Meeting', 'fa-handshake', '#9333ea'],
        'note' => ['Internal note', 'fa-note-sticky', '#64748b'],
    ];

    public const TYPES = self::MANUAL_TYPES + [
        'info_requested' => ['Awaiting customer info', 'fa-hourglass-half', '#7c3aed'],
        'stage_change' => ['Stage changed', 'fa-arrow-right-arrow-left', '#0f172a'],
        'email_out' => ['Email sent', 'fa-paper-plane', '#0891b2'],
        'email_in' => ['Customer email', 'fa-envelope-open-text', '#ea580c'],
        'quote' => ['Quote', 'fa-file-invoice', '#0e7490'],
        'po' => ['Purchase order', 'fa-file-signature', '#16a34a'],
        'system' => ['System', 'fa-gear', '#94a3b8'],
    ];

    protected $fillable = ['lead_id', 'user_id', 'type', 'outcome', 'body', 'occurred_at', 'next_follow_up_at', 'meta'];

    protected $casts = ['occurred_at' => 'datetime', 'next_follow_up_at' => 'datetime', 'meta' => 'array'];

    protected static function booted(): void
    {
        static::creating(function (self $activity) {
            $activity->occurred_at ??= now();
            $activity->user_id ??= auth()->id();
            if ($lead = $activity->lead) {
                $activity->distributor_id ??= $lead->distributor_id;
                $activity->assigned_user_id ??= $lead->assigned_user_id;
                $activity->territory_state_id ??= $lead->territory_state_id;
            }
        });
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? ucfirst($this->type);
    }

    public function typeIcon(): string
    {
        return self::TYPES[$this->type][1] ?? 'fa-circle';
    }

    public function typeColor(): string
    {
        return self::TYPES[$this->type][2] ?? '#64748b';
    }
}
