<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Shared behaviour for anything that lands in the admin inbox (leads, messages, support forms).
 *
 * Using models define a STATUSES constant (value => label, the "new" state first)
 * plus inboxTitle(), inboxSubtitle(), replyEmail() and detailFields().
 */
trait InboxItem
{
    /** @return array<string, string> */
    public static function statuses(): array
    {
        return static::STATUSES;
    }

    public function statusLabel(): string
    {
        return static::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function isNew(): bool
    {
        return $this->status === 'new';
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('status', 'new');
    }

    /** Short preview text for list views. */
    public function inboxSnippet(): ?string
    {
        return null;
    }

    /** Long free-text body shown in its own panel on the detail page. */
    public function inboxBody(): ?string
    {
        return null;
    }

    /** @return array<string, string|null> Label => value pairs for the detail page. */
    public function detailFields(): array
    {
        return [];
    }
}
