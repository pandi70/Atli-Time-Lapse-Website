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

// Automated daily encrypted database backup (SRS §6), kept for CRM_BACKUP_KEEP_DAYS days.
Schedule::command('crm:backup')->dailyAt('02:30')->timezone('Asia/Kolkata')->withoutOverlapping();
