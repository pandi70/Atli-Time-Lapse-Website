<?php

namespace App\Providers;

use App\Models\CompanySetting;
use App\Support\AdminInbox;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->applyMailSettingsFromDatabase();
        $this->shareAdminLayoutData();
        $this->shareSiteLayoutData();
    }

    protected function shareSiteLayoutData(): void
    {
        View::composer(['layouts.site', 'pages.*'], function ($view): void {
            if (! $view->offsetExists('settings')) {
                $view->with('settings', CompanySetting::current());
            }
        });
    }

    protected function shareAdminLayoutData(): void
    {
        View::composer('admin.*', function ($view): void {
            $view->with([
                'settings' => once(fn () => CompanySetting::current()),
                'inboxCounts' => AdminInbox::newCounts(),
                // Cached on the request (not once()) so it always reflects the current request's state.
                'notifCounts' => request()->attributes->get('admin.notifCounts')
                    ?? tap(AdminInbox::notificationCounts(auth()->user()?->notifications_cleared_at),
                        fn ($counts) => request()->attributes->set('admin.notifCounts', $counts)),
                'inboxSources' => AdminInbox::sources(),
            ]);
        });
    }

    protected function applyMailSettingsFromDatabase(): void
    {
        try {
            if (! Schema::hasTable('company_settings')) {
                return;
            }

            $settings = CompanySetting::current();
        } catch (\Throwable) {
            return;
        }

        if (blank($settings->mail_host)) {
            return;
        }

        Config::set('mail.default', $settings->mail_mailer ?: 'smtp');

        Config::set('mail.mailers.smtp.host', $settings->mail_host);
        Config::set('mail.mailers.smtp.port', $settings->mail_port);
        Config::set('mail.mailers.smtp.username', $settings->mail_username);
        Config::set('mail.mailers.smtp.password', $settings->mail_password);
        Config::set('mail.mailers.smtp.encryption', $settings->mail_encryption ?: null);
        Config::set('mail.mailers.smtp.timeout', 10);

        if (filled($settings->mail_from_address)) {
            Config::set('mail.from.address', $settings->mail_from_address);
            Config::set('mail.from.name', $settings->mail_from_name ?: $settings->company_name);
        }
    }
}
