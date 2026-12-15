<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Crm\Terms;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Single-row CRM configuration (SLA, seller identity, T&Cs, email routing).
 */
class CrmSetting extends Model
{
    use Auditable;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'work_days' => 'array',
        'global_brochures' => 'array',
        'breach_digest_enabled' => 'boolean',
    ];

    protected static ?self $cached = null;

    protected static function booted(): void
    {
        static::saving(fn (self $settings) => $settings->standard_terms_hash = Terms::hash($settings->standard_terms));
        static::saved(fn () => static::$cached = null);
    }

    public static function current(): self
    {
        if (static::$cached && static::$cached->exists) {
            return static::$cached;
        }

        return static::$cached = static::query()->first() ?? static::create([
            'work_days' => [1, 2, 3, 4, 5, 6],
            'seller_state_id' => State::byCode(config('crm.default_seller_state_code'))?->id,
            'standard_terms' => Terms::defaultTerms(),
        ]);
    }

    public static function flush(): void
    {
        static::$cached = null;
    }

    public function sellerState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'seller_state_id');
    }

    /** @return array<int, string> */
    public function alertEmails(): array
    {
        $emails = array_filter(array_map('trim', explode(',', (string) $this->internal_alert_emails)));
        if ($emails === []) {
            $company = CompanySetting::current();
            $emails = array_filter([$company->sales_email ?: $company->support_email ?: config('mail.from.address')]);
        }

        return array_values(array_unique($emails));
    }

    public function quotesEmail(): string
    {
        return $this->quotes_email ?: (config('mail.from.address') ?: 'quotes@example.com');
    }

    public function centralBcc(): ?string
    {
        return $this->central_bcc_email ?: ($this->alertEmails()[0] ?? null);
    }

    public function slaHoursFor(?string $kind): ?int
    {
        return match ($kind) {
            'quote_response' => $this->quote_sla_hours,
            'follow_up' => $this->follow_up_sla_hours,
            'revision' => $this->revision_sla_hours,
            'approval' => $this->approval_sla_hours,
            default => null,
        };
    }
}
