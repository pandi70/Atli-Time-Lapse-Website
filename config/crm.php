<?php

/*
|--------------------------------------------------------------------------
| ATLI India CRM (SRS v1.0, Phase 1: Lead-to-PO)
|--------------------------------------------------------------------------
| Timestamps are stored in UTC (config/app.php) and shown in IST everywhere.
| Most business settings (SLA hours, T&Cs, bank details…) live in the
| crm_settings table and are edited from Admin → CRM Settings.
*/

return [
    'display_timezone' => 'Asia/Kolkata',

    // Seller (Central Admin) billing state: GST code. Overridable in CRM Settings.
    'default_seller_state_code' => '33',

    'api' => [
        // Website → CRM ingestion: X-API-Key + X-Signature = HMAC-SHA256(X-Timestamp.'.'.raw_body, secret).
        'key' => env('CRM_API_KEY'),
        'secret' => env('CRM_API_SECRET'),
        'timestamp_tolerance' => 300,
        // Shared token for the inbound-email webhook (?token=… or X-Inbound-Token header).
        'inbound_token' => env('CRM_INBOUND_TOKEN'),
    ],

    'idempotency_minutes' => 15,

    // Email size budget (EC-06): above this, pamphlets are sent as download links instead of attachments.
    'max_attachment_mb' => 15,

    // Download links for pamphlets in emails stay valid this long.
    'pamphlet_link_days' => 30,

    // Inbound mailbox for two-way sync (php artisan crm:fetch-mail). Leave host empty to disable.
    'imap' => [
        'host' => env('CRM_IMAP_HOST'),
        'port' => env('CRM_IMAP_PORT', 993),
        'encryption' => env('CRM_IMAP_ENCRYPTION', 'ssl'),
        'username' => env('CRM_IMAP_USERNAME'),
        'password' => env('CRM_IMAP_PASSWORD'),
        'folder' => env('CRM_IMAP_FOLDER', 'INBOX'),
    ],

    // Files: PO uploads, quote PDFs, pamphlets live on this private disk and are served through signed URLs.
    'disk' => env('CRM_DISK', 'local'),

    // Authentication & hardening (SRS §6). Signed out after this many idle minutes (0 = off).
    'security' => [
        'idle_minutes' => (int) env('CRM_IDLE_TIMEOUT_MINUTES', 30),
    ],

    // Automated daily encrypted database backups (php artisan crm:backup; SRS §6).
    'backup' => [
        'disk' => env('CRM_BACKUP_DISK', 'local'),
        'path' => env('CRM_BACKUP_PATH', 'backups'),
        'keep_days' => (int) env('CRM_BACKUP_KEEP_DAYS', 14),
        // Leave empty to encrypt with APP_KEY. Store this key outside the server: without it a backup cannot be restored.
        'key' => env('CRM_BACKUP_KEY'),
    ],
];
