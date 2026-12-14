<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

// CRM (SRS Phase 1). On shared hosting a single cron entry runs these:
//   * * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=55')->everyMinute()->withoutOverlapping();
Schedule::command('crm:fetch-mail')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('crm:sla-digest')->dailyAt('09:00')->timezone('Asia/Kolkata');

// ERP (SRS Phase 2): flip invoices to Overdue on their due date and mail the aging digest.
Schedule::command('erp:receivables-digest')->dailyAt('09:15')->timezone('Asia/Kolkata');

// Optional WhatsApp Business API module (SRS §5.7): PO and payment reminders; no-op unless WHATSAPP_ENABLED.
Schedule::command('crm:whatsapp-reminders')->dailyAt('10:00')->timezone('Asia/Kolkata');
