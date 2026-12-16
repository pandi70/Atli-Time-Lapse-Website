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
        'imap_enabled' => 'boolean',
        'imap_password' => 'encrypted',
        'imap_last_run_at' => 'datetime',
    ];

    /** Never write the mailbox password, or the 5-minute sync heartbeat, to the audit log. */
    protected array $auditExclude = ['imap_password', 'imap_last_run_at', 'imap_last_status', 'imap_last_message'];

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

    /**
     * Inbound mailbox for two-way sync: the admin-panel settings when a host is saved there,
     * otherwise the CRM_IMAP_* values in .env. Returns null when sync is off.
     *
     * @return array{host: string, port: int, encryption: string, username: ?string, password: ?string, folder: string, source: string}|null
     */
    public function inboundMailbox(): ?array
    {
        if (filled($this->imap_host)) {
            if (! $this->imap_enabled) {
                return null;
            }

            return [
                'host' => $this->imap_host, 'port' => (int) ($this->imap_port ?: 993), 'encryption' => (string) $this->imap_encryption,
                'username' => $this->imap_username, 'password' => $this->imap_password,
                'folder' => $this->imap_folder ?: 'INBOX', 'source' => 'settings',
            ];
        }

        $env = config('crm.imap');
        if (blank($env['host'] ?? null)) {
            return null;
        }

        return [
            'host' => $env['host'], 'port' => (int) ($env['port'] ?: 993), 'encryption' => (string) $env['encryption'],
            'username' => $env['username'], 'password' => $env['password'],
            'folder' => $env['folder'] ?: 'INBOX', 'source' => 'env',
        ];
    }

    /** Last sync result, written without touching the audit log or the settings cache. */
    public function recordInboundRun(string $status, string $message): void
    {
        $this->forceFill([
            'imap_last_run_at' => now(),
            'imap_last_status' => $status,
            'imap_last_message' => \Illuminate\Support\Str::limit($message, 480),
        ])->saveQuietly();
    }
}
