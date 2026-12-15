<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasOwnership;
use App\Support\Crm\Pipeline;
use App\Support\Crm\Sla;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lead extends Model
{
    use Auditable, HasOwnership;

    protected array $auditExclude = ['last_activity_at', 'unread_reply_at', 'last_whatsapp_in_at', 'po_reminder_sent_on'];

    protected $fillable = [
        'reference', 'lead_source', 'stage', 'account_id', 'contact_id', 'contact_name', 'mobile', 'email', 'designation',
        'company_name', 'gstin', 'pincode', 'city', 'state_id', 'project_notes', 'tracking', 'estimated_value',
        'is_incomplete', 'possible_duplicate', 'idempotency_key', 'quote_request_id',
        'sla_kind', 'sla_started_at', 'sla_paused_at', 'sla_paused_minutes', 'first_response_at',
        'next_follow_up_at', 're_engagement_date', 'po_follow_up_date', 'stage_changed_at', 'last_activity_at',
        'unread_reply_at', 'email_failed_at', 'email_failed_reason', 'loss_reason', 'loss_remarks', 'won_at', 'closed_at',
    ];

    protected $casts = [
        'last_whatsapp_in_at' => 'datetime',
        'po_reminder_sent_on' => 'date',
        'tracking' => 'array',
        'estimated_value' => 'decimal:2',
        'is_incomplete' => 'boolean',
        'possible_duplicate' => 'boolean',
        'sla_started_at' => 'datetime',
        'sla_paused_at' => 'datetime',
        'first_response_at' => 'datetime',
        'next_follow_up_at' => 'datetime',
        're_engagement_date' => 'date',
        'po_follow_up_date' => 'date',
        'stage_changed_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'unread_reply_at' => 'datetime',
        'email_failed_at' => 'datetime',
        'won_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    private ?Sla $slaCache = null;

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(LeadItem::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest('occurred_at')->latest('id');
    }

    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    public function emails(): HasMany
    {
        return $this->hasMany(LeadEmail::class)->latest('id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->orderByDesc('version');
    }

    public function activeQuote(): HasOne
    {
        return $this->hasOne(Quote::class)->where('is_active', true);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function quoteRequest(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class);
    }

    /** Finance/Ops sees won deals only (SRS §2.2 "Read-only (Won/PO+)"). */
    public function scopeFinanceVisible(Builder $query): Builder
    {
        return $query->where('leads.stage', Pipeline::WON);
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('stage', Pipeline::CLOSED);
    }

    public function stageLabel(): string
    {
        return Pipeline::label($this->stage);
    }

    public function stageColor(): string
    {
        return Pipeline::color($this->stage);
    }

    public function sourceLabel(): string
    {
        return Pipeline::SOURCES[$this->lead_source] ?? $this->lead_source;
    }

    public function isClosed(): bool
    {
        return Pipeline::isClosed($this->stage);
    }

    /** SLA state computed at "now" (memoised per instance). */
    public function sla(): Sla
    {
        return $this->slaCache ??= Sla::for($this);
    }

    public function forgetSla(): void
    {
        $this->slaCache = null;
    }

    public function whatsappUrl(): ?string
    {
        if (! $this->mobile) {
            return null;
        }

        return 'https://wa.me/91'.$this->mobile.'?text='.rawurlencode("Hello {$this->contact_name}, regarding your ATLI enquiry {$this->reference}: ");
    }

    /** Plus-addressing token used in Reply-To: RFQ-2627-0001 → rfq26270001. */
    public function replyToken(): string
    {
        return strtolower(str_replace('-', '', $this->reference));
    }

    public function itemsSummary(): string
    {
        return $this->items->map(fn ($item) => $item->sku_code.' × '.$item->quantity.($item->needs_solar ? ' (solar)' : ''))->implode(', ');
    }
}
