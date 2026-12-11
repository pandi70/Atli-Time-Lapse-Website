<?php

namespace App\Support;

use App\Models\CompanySetting;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use App\Models\PartnerApplication;
use App\Models\QuoteRequest;
use App\Models\ServiceRequest;
use App\Models\WarrantyRegistration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Registry of everything that arrives through the public site and shows up in the admin inbox.
 */
class AdminInbox
{
    /**
     * @return array<string, array{label: string, singular: string, icon: string, model: class-string, route: string, color: string}>
     */
    public static function sources(): array
    {
        return [
            'quote-requests' => ['label' => 'Quote Requests', 'singular' => 'Quote request', 'icon' => 'document-text', 'model' => QuoteRequest::class, 'route' => 'admin.quote-requests', 'color' => '#2563eb'],
            'partner-applications' => ['label' => 'Partner Applications', 'singular' => 'Partner application', 'icon' => 'briefcase', 'model' => PartnerApplication::class, 'route' => 'admin.partner-applications', 'color' => '#16a34a'],
            'contact-messages' => ['label' => 'Contact Messages', 'singular' => 'Contact message', 'icon' => 'chat-bubble-left-right', 'model' => ContactMessage::class, 'route' => 'admin.contact-messages', 'color' => '#9333ea'],
            'service-requests' => ['label' => 'Service Requests', 'singular' => 'Service request', 'icon' => 'wrench-screwdriver', 'model' => ServiceRequest::class, 'route' => 'admin.service-requests', 'color' => '#ea580c'],
            'warranty-registrations' => ['label' => 'Warranty Registrations', 'singular' => 'Warranty registration', 'icon' => 'shield-check', 'model' => WarrantyRegistration::class, 'route' => 'admin.warranty-registrations', 'color' => '#0891b2'],
        ];
    }

    /** @return array{label: string, singular: string, icon: string, model: class-string, route: string, color: string} */
    public static function source(string $key): array
    {
        return static::sources()[$key];
    }

    /**
     * Number of unhandled ("new") items per source, computed once per request.
     *
     * @return array<string, int>
     */
    public static function newCounts(): array
    {
        return once(function () {
            try {
                return collect(static::sources())->map(fn ($source) => $source['model']::unread()->count())->all();
            } catch (\Throwable) {
                // Missing tables (e.g. before migrating) shouldn't take the whole admin down.
                return array_fill_keys(array_keys(static::sources()), 0);
            }
        });
    }

    /**
     * New items for the notification bell: like newCounts(), but only those received
     * after the admin last pressed "Clear all".
     */
    public static function notificationCounts(?\DateTimeInterface $clearedAt): array
    {
        if (! $clearedAt) {
            return static::newCounts();
        }

        try {
            return collect(static::sources())
                ->map(fn ($source) => $source['model']::unread()->where('created_at', '>', $clearedAt)->count())
                ->all();
        } catch (\Throwable) {
            return array_fill_keys(array_keys(static::sources()), 0);
        }
    }

    /** Remember the list URL (status, search, page) so a record's Back link returns to it. */
    public static function rememberListUrl(string $key): void
    {
        session()->put("inbox_list_url.{$key}", request()->fullUrl());
    }

    /** The list to go back to: the remembered filtered list, or the plain list. */
    public static function listUrl(string $key): string
    {
        $base = route(static::sources()[$key]['route'].'.index');
        $remembered = session("inbox_list_url.{$key}");

        return is_string($remembered) && str_starts_with($remembered, $base) ? $remembered : $base;
    }

    public static function totalNew(): int
    {
        return array_sum(static::newCounts());
    }

    /** SMTP details are saved in Admin → Email Configuration (the app only uses them when a host is set). */
    public static function mailConfigured(?CompanySetting $settings = null): bool
    {
        $settings ??= CompanySetting::current();

        return filled($settings->mail_host) && filled($settings->mail_from_address);
    }

    /** Status an item moves to after the admin replies, or null to leave it unchanged. */
    public static function repliedStatus(string $key): ?string
    {
        return [
            'quote-requests' => 'contacted',
            'partner-applications' => 'contacted',
            'contact-messages' => 'replied',
            'service-requests' => 'in_progress',
        ][$key] ?? null;
    }

    /**
     * Default subject and body for replying to an inbox item.
     *
     * @return array{subject: string, body: string}
     */
    public static function replyTemplate(string $key, Model $item, ?User $admin = null, ?CompanySetting $settings = null): array
    {
        $settings ??= CompanySetting::current();
        $company = $settings->company_name;
        $name = $key === 'quote-requests' ? $item->first_name : strtok((string) $item->name, ' ');

        [$subject, $intro] = match ($key) {
            'quote-requests' => [
                "Your quote request - {$company}",
                'Thank you for requesting a quote'.($item->product ? " for the {$item->product->name}" : '')
                    .($item->quantity ? " (quantity: {$item->quantity})" : '').". We have reviewed your project requirements and are happy to help.\n\n[Add pricing, delivery time and next steps here.]",
            ],
            'partner-applications' => [
                "Your partner application - {$company}",
                "Thank you for your interest in becoming a {$company} {$item->partner_type} partner for {$item->region}. We would love to learn more about {$item->company_name}.\n\n[Add partnership details or suggest a time for a call here.]",
            ],
            'contact-messages' => [
                "Re: your message to {$company}",
                "Thank you for getting in touch with {$company}.\n\n[Write your answer here.]",
            ],
            'service-requests' => [
                "Your service request: {$item->request_type}",
                "We have received your service request".($item->model ? " for your {$item->model}" : '').($item->location ? " at {$item->location}" : '')
                    .".\n\n[Add the next steps, a visit date or troubleshooting instructions here.]",
            ],
            'warranty-registrations' => [
                "Your warranty registration - {$item->model} ({$item->serial_number})",
                "Thank you for registering your {$item->model} (serial number {$item->serial_number}).\n\n[Confirm the warranty or ask for any missing details here.]",
            ],
        };

        $original = $item->inboxBody();
        $quote = $original
            ? "\n\n----- Your original message ({$item->created_at->format('d M Y')}) -----\n".$original
            : '';

        $signature = collect([
            'Best regards,',
            $admin?->name,
            $company,
            $settings->phone ? 'Phone: '.$settings->phone : null,
            $settings->support_email ? 'Email: '.$settings->support_email : null,
            url('/'),
        ])->filter()->implode("\n");

        return [
            'subject' => $subject,
            'body' => "Dear {$name},\n\n{$intro}\n\n{$signature}{$quote}",
        ];
    }

    /** URL of the detail page for an inbox item. */
    public static function url(string $key, $item): string
    {
        return route(static::source($key)['route'].'.show', $item);
    }

    /**
     * The latest submissions across every source, newest first.
     *
     * @return Collection<int, array{key: string, source: array, item: \Illuminate\Database\Eloquent\Model, url: string}>
     */
    public static function recent(int $limit = 8): Collection
    {
        return collect(static::sources())
            ->flatMap(function ($source, $key) use ($limit) {
                $query = $source['model']::query()->latest()->take($limit);
                if ($key === 'quote-requests') {
                    $query->with('product');
                }

                return $query->get()->map(fn ($item) => [
                    'key' => $key,
                    'source' => $source,
                    'item' => $item,
                    'url' => static::url($key, $item),
                ]);
            })
            ->sortByDesc(fn ($entry) => $entry['item']->created_at)
            ->take($limit)
            ->values();
    }

    /**
     * Submissions per day for the last $days days (oldest first), per source.
     *
     * @return array{labels: array<int, string>, series: array<string, array<int, int>>, totals: array<int, int>}
     */
    public static function activity(int $days = 14): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $dates = collect(range(0, $days - 1))->map(fn ($i) => $start->copy()->addDays($i)->toDateString());

        $series = collect(static::sources())->map(function ($source) use ($start, $dates) {
            $perDay = $source['model']::where('created_at', '>=', $start)
                ->pluck('created_at')
                ->countBy(fn ($date) => $date->toDateString());

            return $dates->map(fn ($date) => (int) ($perDay[$date] ?? 0))->all();
        })->all();

        $totals = $dates->keys()->map(fn ($i) => array_sum(array_column($series, $i)))->all();

        return [
            'labels' => $dates->map(fn ($date) => Carbon::parse($date)->format('d M'))->all(),
            'series' => $series,
            'totals' => $totals,
        ];
    }
}
