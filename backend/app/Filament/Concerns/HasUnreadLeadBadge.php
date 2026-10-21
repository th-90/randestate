<?php

namespace App\Filament\Concerns;

/**
 * Sidebar badge for lead resources: the number of rows this admin has not
 * opened yet (`read_at IS NULL` — the same flag the row's "Mark as read"
 * action clears). Returns null at zero so Filament renders no badge at all,
 * which is what the owner asked for: a quiet channel shows no number.
 *
 * The count is global, not per-admin: leads are a shared inbox, and the
 * `read_at` flag is on the lead row itself, so "new" means "nobody has
 * opened it yet" — consistent with the dashboard card and the row action.
 */
trait HasUnreadLeadBadge
{
    public static function getNavigationBadge(): ?string
    {
        $unread = static::getModel()::query()->whereNull('read_at')->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }
}
