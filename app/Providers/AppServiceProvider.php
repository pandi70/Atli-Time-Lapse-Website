<?php

namespace App\Providers;

use App\Listeners\MarkCrmEmailSent;
use App\Models\CompanySetting;
use App\Models\LeadEmail;
use App\Models\User;
use App\Support\AdminInbox;
use App\Support\Crm\India;
use App\Support\Crm\Rbac;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->configureCrm();
        $this->shareAdminLayoutData();
        $this->shareSiteLayoutData();
    }

    protected function configureCrm(): void
    {
        // Central Admin passes every permission check (SRS §2.2).
        Gate::before(fn (User $user) => $user->hasRole(Rbac::CENTRAL_ADMIN) ? true : null);

        // Appendix A.1: 30 requests/minute per IP, 5/minute per mobile and per email.
        RateLimiter::for('crm-ingest', function (Request $request) {
            $mobile = India::normalizeMobile($request->json('contact.mobile'));
            $email = India::normalizeEmail($request->json('contact.email'));

            return array_filter([
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                $mobile ? Limit::perMinute(5)->by('m:'.$mobile) : null,
                $email ? Limit::perMinute(5)->by('e:'.$email) : null,
            ]);
        });

        Event::listen(MessageSent::class, MarkCrmEmailSent::class);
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
                'crmApprovals' => once(function () {
                    try {
                        return \App\Models\Quote::where('approval_status', 'pending_approval')->where('status', 'draft')->count();
                    } catch (\Throwable) {
                        return 0;
                    }
                }),
                'crmWhatsappUnmatched' => once(function () {
                    try {
                        return auth()->user()?->can('emails.unmatched') ? \App\Models\WhatsappMessage::unmatched()->count() : 0;
                    } catch (\Throwable) {
                        return 0;
                    }
                }),
                'crmUnmatched' => once(function () {
                    try {
                        return LeadEmail::unmatched()->count();
                    } catch (\Throwable) {
                        return 0;
                    }
                }),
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
