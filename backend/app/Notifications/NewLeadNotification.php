<?php

namespace App\Notifications;

use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\Entrustments\EntrustmentResource;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Resources\PropertyRequests\PropertyRequestResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notification;

/**
 * Admin-facing database notification for a new public lead (message,
 * subscriber, land offer, property request), shown in Filament's bell.
 *
 * Two contract points this class owns:
 *  - `data.format = 'filament'` — Filament's bell only lists rows carrying it
 *    (see Filament\Notifications\Livewire\DatabaseNotifications::getNotificationsQuery).
 *  - `data.lead_ref` ("contact:42") — the correlation key between the bell
 *    entry and the lead row's "Mark as read" action.
 *  - `data.duration = 'persistent'` — see toDatabase(): anything else makes
 *    Filament delete the row seconds after it is seen.
 *
 * Recipients are every is_admin user; delivery is the database channel only
 * (no mail). Sending is best-effort: LeadController never lets a failure here
 * break a public lead submission.
 */
class NewLeadNotification extends Notification
{
    /**
     * @param  string  $titleKey  Translation key, not a literal. The row is
     *                            stored once but read by whoever opens the
     *                            panel, so the title is translated at render
     *                            time (see App\Filament\Livewire\DatabaseNotifications)
     *                            rather than frozen in the sender's locale.
     */
    public function __construct(
        public Model $lead,
        public string $titleKey,
        public string $body,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Mirrors Filament's own Notification::getDatabaseMessage() contract:
     *  - format = 'filament': the bell only lists rows carrying it.
     *  - duration = 'persistent': without it the card falls back to the 6s
     *    default, auto-dismisses, and Filament's `notificationClosed` handler
     *    DELETES the row (removeNotification) — a silent data-loss path.
     *  - actions: the bell renders these as buttons. Filament's
     *    Notification::fromArray() maps a fixed key set and has NO `url` key,
     *    so a bare `url` would be silently dropped — an action carrying one is
     *    the only way to make a stored notification clickable.
     *
     * `title` holds a translation KEY; the panel resolves it on render.
     *
     * @return array{format: string, duration: string, title: string, body: string, lead_ref: string, actions: array<int, array<string, mixed>>}
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'format' => 'filament',
            'duration' => 'persistent',
            'title' => $this->titleKey,
            'body' => $this->body,
            'lead_ref' => self::refFor($this->lead),
            'actions' => array_filter([
                $this->viewAction(),
            ]),
        ];
    }

    /**
     * The "view the lead" button, linking to the resource list the lead lives
     * in. Leads have no edit page, so the index is the destination.
     *
     * @return array<string, mixed>|null
     */
    private function viewAction(): ?array
    {
        $url = self::urlFor($this->lead);

        if ($url === null) {
            return null;
        }

        return [
            'name' => 'view',
            'label' => __('admin.notifications.view'),
            'url' => $url,
            'color' => 'primary',
            'size' => 'sm',
            'shouldMarkAsRead' => true,
        ];
    }

    /**
     * Admin URL for a lead's resource list, or null when the model has no
     * resource (so an unknown lead type degrades to a plain notification
     * rather than a broken link).
     */
    public static function urlFor(Model $lead): ?string
    {
        $resource = match (class_basename($lead)) {
            'Contact' => ContactResource::class,
            'Entrustment' => EntrustmentResource::class,
            'Newsletter' => NewsletterResource::class,
            'PropertyRequest' => PropertyRequestResource::class,
            default => null,
        };

        if ($resource === null) {
            return null;
        }

        return $resource::getUrl('index', panel: 'admin');
    }

    /**
     * Correlation key for a lead model, e.g. "contact:42". Model class
     * basenames are unique across the four lead tables, so the ref is
     * globally unique.
     */
    public static function refFor(Model $lead): string
    {
        return strtolower(class_basename($lead)).':'.$lead->getKey();
    }

    /**
     * Mark every unread bell entry for this ref as read (idempotent).
     */
    public static function markRefRead(string $ref): void
    {
        DatabaseNotification::query()
            ->where('data->lead_ref', $ref)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
