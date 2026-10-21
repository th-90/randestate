<?php

namespace App\Filament\Livewire;

use Filament\Livewire\DatabaseNotifications as BaseDatabaseNotifications;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The admin bell lists only notifications the admin has not dealt with yet.
 *
 * Filament's base query returns every stored notification regardless of
 * `read_at`, so a notification the admin had already handled on its resource
 * page stayed in the panel forever. Here the panel is an inbox: a row leaves
 * it once it is marked read, whether from the panel itself or from the
 * "Mark as read" row action on the resource page.
 *
 * Extends the *panel* component (Filament\Livewire\DatabaseNotifications), not
 * the notifications-level one: the panel class is what supplies getUser(),
 * getPollingInterval() and getTrigger(). Extending the lower class silently
 * drops the bell button.
 *
 * The unread count and the badge are unaffected — they already query unread
 * rows only.
 */
class DatabaseNotifications extends BaseDatabaseNotifications
{
    public function getNotificationsQuery(): Builder|Relation
    {
        return parent::getNotificationsQuery()->whereNull('read_at');
    }

    /**
    /**
     * Resolve the stored title key in the reader's locale.
     *
     * The title is stored as a translation key (e.g.
     * "admin.notifications.new_message") because a notification is written once
     * but read by whoever opens the panel — translating at send time would
     * freeze it in the sender's locale. `__()` returns the key unchanged when
     * no translation exists, so an unknown key degrades to readable text
     * rather than an empty title.
     */
    public function getNotification(DatabaseNotification $notification): Notification
    {
        $notification = parent::getNotification($notification);

        $title = $notification->getTitle();

        if (filled($title)) {
            $notification->title(__($title));
        }

        return $notification;
    }
}
