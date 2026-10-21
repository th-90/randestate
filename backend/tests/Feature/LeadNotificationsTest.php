<?php

namespace Tests\Feature;

use App\Filament\Livewire\DatabaseNotifications;
use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Filament\Resources\Entrustments\Pages\ListEntrustments;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Resources\Newsletters\Pages\ListNewsletters;
use App\Filament\Resources\PropertyRequests\Pages\ListPropertyRequests;
use App\Filament\Widgets\DashboardStats;
use App\Models\Contact;
use App\Models\DlsLocation;
use App\Models\Entrustment;
use App\Models\Governorate;
use App\Models\Newsletter;
use App\Models\Property;
use App\Models\PropertyRequest;
use App\Models\PropertyType;
use App\Models\User;
use App\Notifications\NewLeadNotification;
use Filament\Enums\DatabaseNotificationsPosition;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/**
 * The admin bell ("new message / subscriber / land offer / property request")
 * and the row action that clears it. Correlation contract lives on
 * NewLeadNotification (data.format = 'filament', data.lead_ref).
 */
class LeadNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_message_creates_an_unread_admin_bell_entry(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->postJson('/api/contacts', [
            'first_name' => 'Sara',
            'last_name' => 'Ahmad',
            'email' => 'sara@example.com',
            'subject' => 'Question',
            'message' => 'Hello',
        ])->assertCreated();

        $contact = Contact::query()->sole();
        $notification = DatabaseNotification::query()->sole();

        $this->assertSame(NewLeadNotification::class, $notification->type);
        $this->assertTrue($admin->is($notification->notifiable));
        $this->assertNull($notification->read_at);

        $this->assertSame('filament', $notification->data['format']);
        // Without a finite-less duration Filament auto-dismisses the card and
        // DELETES the row (notificationClosed -> removeNotification).
        $this->assertSame('persistent', $notification->data['duration']);
        // The title is stored as a translation key, not a literal, so the row
        // renders in whatever locale the reader has (see the panel component).
        $this->assertSame('admin.notifications.new_message', $notification->data['title']);
        $this->assertSame('Sara Ahmad — Question', $notification->data['body']);
        $this->assertSame('contact:'.$contact->getKey(), $notification->data['lead_ref']);

        // Non-admins must not be notified.
        $this->assertSame(0, $member->notifications()->count());
    }

    public function test_re_subscribing_an_existing_address_does_not_notify_again(): void
    {
        User::factory()->admin()->create();

        foreach (['subscribe@example.com', 'subscribe@example.com'] as $email) {
            $this->postJson('/api/newsletter', ['email' => $email])->assertCreated();
        }

        $this->assertSame(1, DatabaseNotification::query()->count());
    }

    public function test_the_mark_as_read_row_action_clears_the_lead_and_its_notification(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::create([
            'first_name' => 'Sara',
            'last_name' => 'Ahmad',
            'email' => 'sara@example.com',
            'subject' => 'Question',
            'message' => 'Hello',
        ]);
        $admin->notify(new NewLeadNotification($contact, 'New message', 'Sara Ahmad — Question'));

        Livewire::actingAs($admin)
            ->test(ListContacts::class)
            ->assertTableActionVisible('markAsRead', $contact)
            ->callTableAction('markAsRead', $contact)
            ->assertTableActionHidden('markAsRead', $contact);

        $this->assertNotNull($contact->refresh()->read_at);
        $this->assertNotNull($admin->notifications()->sole()->read_at);
    }

    public function test_land_offer_and_property_request_intake_notify_and_their_rows_can_be_marked_read(): void
    {
        $admin = User::factory()->admin()->create();
        $type = PropertyType::factory()->create();
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
            'village' => 'الجيزة',
            'village_code' => 1234,
            'basin' => 'الحوض الأول',
            'basin_number' => 7,
        ]);
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي الزرقاء',
            'village' => 'الرصيفة',
            'village_code' => 4321,
            'basin' => 'حوض الرصيفة',
            'basin_number' => 3,
        ]);

        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'property_type_id' => $type->id,
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1234,
            'basin_number' => 7,
            'plot_number' => '15/55',
            'size' => 600,
            'description' => 'أرغب بعرض الأرض للبيع.',
        ])->assertCreated();

        $this->postJson('/api/property-requests', [
            'first_name' => 'ليلى',
            'last_name' => 'Ahmad',
            'email' => 'laila@example.com',
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي الزرقاء',
            'village_code' => 4321,
            'basin_number' => 3,
            'min_price' => 100000,
            'message' => 'أبحث عن أرض سكنية.',
        ])->assertCreated();

        $entrustment = Entrustment::query()->sole();
        $request = PropertyRequest::query()->sole();

        $this->assertSame(
            ['admin.notifications.new_land_offer', 'admin.notifications.new_property_request'],
            DatabaseNotification::query()->pluck('data')->map(fn (array $data): string => $data['title'])->sort()->values()->all(),
        );
        $entrustmentRef = 'entrustment:'.$entrustment->getKey();
        $requestRef = 'propertyrequest:'.$request->getKey();

        Livewire::actingAs($admin)
            ->test(ListEntrustments::class)
            ->callTableAction('markAsRead', $entrustment);
        $this->assertNotNull($entrustment->refresh()->read_at);
        $this->assertNotNull($this->notificationFor($entrustmentRef)->read_at);

        Livewire::actingAs($admin)
            ->test(ListPropertyRequests::class)
            ->callTableAction('markAsRead', $request);
        $this->assertNotNull($request->refresh()->read_at);
        $this->assertNotNull($this->notificationFor($requestRef)->read_at);
    }

    public function test_the_subscriber_row_action_clears_the_notification(): void
    {
        $admin = User::factory()->admin()->create();
        $this->postJson('/api/newsletter', ['email' => 'reader@example.com'])->assertCreated();
        $subscriber = Newsletter::query()->sole();
        $ref = 'newsletter:'.$subscriber->getKey();
        $this->assertNull($this->notificationFor($ref)->read_at);

        Livewire::actingAs($admin)
            ->test(ListNewsletters::class)
            ->callTableAction('markAsRead', $subscriber);

        $this->assertNotNull($subscriber->refresh()->read_at);
        $this->assertNotNull($this->notificationFor($ref)->read_at);
    }

    public function test_a_notification_failure_never_fails_the_submission(): void
    {
        User::factory()->admin()->create();
        Notification::shouldReceive('send')->andThrow(new RuntimeException('bell unavailable'));

        $this->postJson('/api/contacts', [
            'first_name' => 'Sara',
            'last_name' => 'Ahmad',
            'email' => 'sara@example.com',
            'subject' => 'Question',
            'message' => 'Hello',
        ])->assertCreated();

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_the_bell_lives_in_the_sidebar_with_an_unread_badge(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertSame(
            DatabaseNotificationsPosition::Sidebar,
            Filament::getPanel('admin')->getDatabaseNotificationsPosition(),
        );

        // No unread entries yet: trigger in the sidebar, no badge, and the
        // topbar trigger must be gone (the two positions are exclusive).
        $page = $this->actingAs($admin)->get('/admin');
        $page->assertSuccessful();
        $page->assertSee('fi-sidebar-database-notifications-btn', false);
        $page->assertDontSee('fi-sidebar-database-notifications-btn-badge-ctn', false);
        $page->assertDontSee('fi-topbar-database-notifications-btn', false);

        $contact = Contact::create([
            'first_name' => 'Sara',
            'last_name' => 'Ahmad',
            'email' => 'sara@example.com',
            'subject' => 'Question',
            'message' => 'Hello',
        ]);
        $admin->notify(new NewLeadNotification($contact, 'New message', 'Sara Ahmad — Question'));

        $page = $this->actingAs($admin)->get('/admin');
        $page->assertSee('fi-sidebar-database-notifications-btn-badge-ctn', false);
    }

    public function test_the_dashboard_cards_show_the_new_count_per_channel(): void
    {
        $admin = User::factory()->admin()->create();

        // Two contacts, one already read; one entrustment, unread.
        Contact::create(['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.com', 'subject' => 'S', 'message' => 'M']);
        Contact::create(['first_name' => 'C', 'last_name' => 'D', 'email' => 'c@example.com', 'subject' => 'S', 'message' => 'M'])
            ->forceFill(['read_at' => now()])->save();

        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
            'village' => 'الجيزة',
            'village_code' => 1234,
            'basin' => 'الحوض الأول',
            'basin_number' => 7,
        ]);
        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'property_type_id' => PropertyType::factory()->create()->id,
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1234,
            'basin_number' => 7,
            'plot_number' => '15/55',
            'size' => 600,
            'description' => 'أرغب بعرض الأرض للبيع.',
        ])->assertCreated();

        $html = Livewire::actingAs($admin)->test(DashboardStats::class)->html();

        // Contacts card: total 2, "1 new". Entrustments: total 1, "1 new".
        $this->assertStringContainsString(__('admin.stats.new_count', ['count' => 1]), $html);
        // A channel with no unread rows must NOT print a new-count line.
        $this->assertStringNotContainsString(__('admin.stats.new_count', ['count' => 0]), $html);
        $this->assertStringContainsString(__('admin.stats.contacts_desc'), $html);
    }

    public function test_lead_nav_badges_show_unread_and_disappear_at_zero(): void
    {
        $admin = User::factory()->admin()->create();

        // Nothing unread: no badge on any lead resource.
        $this->assertNull(ContactResource::getNavigationBadge());
        $this->assertNull(NewsletterResource::getNavigationBadge());

        Contact::create(['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.com', 'subject' => 'S', 'message' => 'M']);
        Contact::create(['first_name' => 'C', 'last_name' => 'D', 'email' => 'c@example.com', 'subject' => 'S', 'message' => 'M']);

        $this->assertSame('2', ContactResource::getNavigationBadge());
        $this->assertNull(NewsletterResource::getNavigationBadge(), 'a quiet channel shows no number');

        // The sidebar renders the badge for the unread channel only.
        $page = $this->actingAs($admin)->get('/admin');
        $page->assertSuccessful();
        $page->assertSee('fi-sidebar-item-badge-ctn', false);
    }

    public function test_unread_rows_are_highlighted_and_read_rows_are_not(): void
    {
        $admin = User::factory()->admin()->create();

        $unread = Contact::create(['first_name' => 'New', 'last_name' => 'Lead', 'email' => 'new@example.com', 'subject' => 'S', 'message' => 'M']);
        $read = Contact::create(['first_name' => 'Old', 'last_name' => 'Lead', 'email' => 'old@example.com', 'subject' => 'S', 'message' => 'M']);
        $read->forceFill(['read_at' => now()])->save();

        Livewire::actingAs($admin)
            ->test(ListContacts::class)
            ->assertSee('admin-row-unread', false)
            // The class is on the unread row only: exactly one occurrence in
            // the rendered table body.
            ->assertSeeHtml('admin-row-unread');

        $html = Livewire::actingAs($admin)->test(ListContacts::class)->html();
        $this->assertSame(1, substr_count($html, 'admin-row-unread'), 'only the unread row is highlighted');
    }

    public function test_each_lead_notification_carries_a_link_to_its_resource_list(): void
    {
        User::factory()->admin()->create();

        $this->postJson('/api/contacts', [
            'first_name' => 'Sara',
            'last_name' => 'Ahmad',
            'email' => 'sara@example.com',
            'subject' => 'Question',
            'message' => 'Hello',
        ])->assertCreated();

        $notification = DatabaseNotification::query()->sole();
        $actions = $notification->data['actions'];

        $this->assertCount(1, $actions);
        $this->assertSame('view', $actions[0]['name']);
        $this->assertSame('primary', $actions[0]['color']);
        $this->assertTrue($actions[0]['shouldMarkAsRead']);
        $this->assertStringContainsString('/admin/contacts', $actions[0]['url']);
    }

    public function test_every_lead_type_links_to_its_own_resource_list(): void
    {
        User::factory()->admin()->create();
        $type = PropertyType::factory()->create();
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
            'village' => 'الجيزة',
            'village_code' => 1234,
            'basin' => 'الحوض الأول',
            'basin_number' => 7,
        ]);
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي الزرقاء',
            'village' => 'الرصيفة',
            'village_code' => 4321,
            'basin' => 'حوض الرصيفة',
            'basin_number' => 3,
        ]);

        $this->postJson('/api/newsletter', ['email' => 'sub@example.com'])->assertCreated();
        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'property_type_id' => $type->id,
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1234,
            'basin_number' => 7,
            'plot_number' => '15/55',
            'size' => 600,
            'description' => 'أرغب بعرض الأرض للبيع.',
        ])->assertCreated();
        $this->postJson('/api/property-requests', [
            'first_name' => 'ليلى',
            'last_name' => 'Ahmad',
            'email' => 'laila@example.com',
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي الزرقاء',
            'village_code' => 4321,
            'basin_number' => 3,
            'min_price' => 100000,
            'message' => 'أبحث عن أرض سكنية.',
        ])->assertCreated();

        $urls = DatabaseNotification::query()
            ->get()
            ->map(fn (DatabaseNotification $n) => $n->data['actions'][0]['url'])
            ->all();

        $this->assertCount(3, $urls);
        $joined = implode(' ', $urls);
        $this->assertStringContainsString('/admin/newsletters', $joined);
        $this->assertStringContainsString('/admin/entrustments', $joined);
        $this->assertStringContainsString('/admin/property-requests', $joined);
    }

    public function test_a_lead_model_with_no_resource_degrades_to_a_plain_notification(): void
    {
        // No resource maps to this model, so the notification must still be
        // valid — just without a link — rather than carrying a broken URL.
        $this->assertNull(NewLeadNotification::urlFor(new Property));
    }

    public function test_the_notification_panel_opens_from_the_start_edge(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->notify(new NewLeadNotification(
            Contact::create(['first_name' => 'S', 'last_name' => 'A', 'email' => 's@example.com', 'subject' => 'S', 'message' => 'M']),
            'New message',
            'S A',
        ));

        $html = Livewire::actingAs($admin)->test(DatabaseNotifications::class)->html();

        // The override must win over the vendor view, which hardcodes the
        // default (end) position.
        $this->assertStringContainsString('fi-modal-slide-over-from-start', $html);
        $this->assertStringNotContainsString('fi-modal-slide-over-from-end', $html);
    }

    public function test_the_notification_panel_is_offset_past_the_sidebar(): void
    {
        // The slide-over is pinned to the viewport by Filament, so without an
        // offset it lands on top of the sidebar. The offset lives in the
        // admin-chrome stylesheet; this guards it against a silent removal.
        $css = file_get_contents(resource_path('views/filament/panels/admin-chrome.blade.php'));

        $this->assertStringContainsString('fi-modal-slide-over-from-start', $css);
        $this->assertStringContainsString('margin-inline-start: var(--sidebar-width)', $css);
        // Logical property, so it flips with the panel's direction.
        $this->assertStringNotContainsString('margin-left: var(--sidebar-width)', $css);
    }

    public function test_the_notification_panel_slides_out_from_under_the_sidebar(): void
    {
        // Filament stacks the slide-over at z-40, above the sidebar (z-20), so
        // it covered the sidebar. It must sit below it to slide out from under.
        $css = file_get_contents(resource_path('views/filament/panels/admin-chrome.blade.php'));

        $this->assertMatchesRegularExpression(
            '/fi-modal-window-ctn\s*\{\s*z-index:\s*10;/',
            $css,
            'the slide-over container must sit below the sidebar (z-20)',
        );
    }

    public function test_the_notification_panel_fits_below_the_topbar(): void
    {
        // The panel is pinned to the viewport, so its top edge sat behind the
        // topbar. It must start below it, using the same --topbar-height the
        // topbar itself uses so the two cannot drift apart.
        $css = file_get_contents(resource_path('views/filament/panels/admin-chrome.blade.php'));

        $this->assertStringContainsString('margin-block-start: var(--topbar-height)', $css);
        $this->assertStringContainsString('height: calc(100dvh - var(--topbar-height))', $css);
    }

    public function test_the_bell_toggles_the_panel_closed_on_a_second_click(): void
    {
        // Filament's modal trigger only dispatches `open-modal`, so a second
        // click on the bell did nothing. The override adds a capture-phase
        // handler that closes when the panel is already open.
        $view = file_get_contents(resource_path('views/vendor/filament-notifications/database-notifications.blade.php'));

        $this->assertStringContainsString('x-on:click.capture', $view);
        $this->assertStringContainsString('fi-modal-open', $view);
        $this->assertStringContainsString('close-modal', $view);
    }

    public function test_notifications_persist_until_pressed(): void
    {
        // `duration: persistent` is what stops Filament's 6s auto-dismiss,
        // whose close() fires `notificationClosed` -> removeNotification(),
        // DELETING the row. Without it a notification vanishes unread.
        $admin = User::factory()->admin()->create();
        $contact = Contact::create(['first_name' => 'S', 'last_name' => 'A', 'email' => 's@example.com', 'subject' => 'S', 'message' => 'M']);
        $admin->notify(new NewLeadNotification($contact, 'New message', 'S A'));

        $notification = DatabaseNotification::query()->sole();

        $this->assertSame('persistent', $notification->data['duration']);
        $this->assertNull($notification->read_at, 'a new notification starts unread');
    }

    public function test_the_panel_lists_only_unread_notifications(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::create(['first_name' => 'S', 'last_name' => 'A', 'email' => 's@example.com', 'subject' => 'S', 'message' => 'M']);

        $admin->notify(new NewLeadNotification($contact, 'New message', 'Unread one'));
        $admin->notify(new NewLeadNotification($contact, 'New message', 'Read one'));

        // Mark the second read, as the resource-page row action would.
        $admin->notifications()->where('data->body', 'Read one')->update(['read_at' => now()]);

        $component = Livewire::actingAs($admin)->test(DatabaseNotifications::class);

        $component->assertSee('Unread one');
        $component->assertDontSee('Read one');
        $this->assertSame(1, $component->instance()->getNotifications()->count());
    }

    public function test_the_panel_component_extends_the_panel_base_class(): void
    {
        // The panel base class supplies getUser(), getPollingInterval() and
        // getTrigger(). Extending the notifications-level class instead drops
        // all three and the bell button silently disappears from the sidebar.
        $this->assertInstanceOf(
            \Filament\Livewire\DatabaseNotifications::class,
            new DatabaseNotifications,
        );
    }

    public function test_the_notification_title_is_translated_for_the_reader(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::create(['first_name' => 'S', 'last_name' => 'A', 'email' => 's@example.com', 'subject' => 'S', 'message' => 'M']);

        $admin->notify(new NewLeadNotification($contact, 'admin.notifications.new_message', 'Body'));

        $component = Livewire::actingAs($admin)->test(DatabaseNotifications::class);

        $row = $admin->notifications()->sole();

        app()->setLocale('ar');
        $this->assertSame('رسالة جديدة', $component->instance()->getNotification($row)->getTitle());

        app()->setLocale('en');
        $this->assertSame('New message', $component->instance()->getNotification($row)->getTitle());
    }

    public function test_the_stored_title_is_a_translation_key_not_a_literal(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::create(['first_name' => 'S', 'last_name' => 'A', 'email' => 's@example.com', 'subject' => 'S', 'message' => 'M']);

        $admin->notify(new NewLeadNotification($contact, 'admin.notifications.new_message', 'Body'));

        // Storing a literal would freeze the title in the sender's locale.
        $this->assertSame(
            'admin.notifications.new_message',
            $admin->notifications()->sole()->data['title'],
        );
    }

    public function test_an_unknown_title_key_degrades_to_readable_text(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::create(['first_name' => 'S', 'last_name' => 'A', 'email' => 's@example.com', 'subject' => 'S', 'message' => 'M']);

        $admin->notify(new NewLeadNotification($contact, 'admin.notifications.does_not_exist', 'Body'));

        $component = Livewire::actingAs($admin)->test(DatabaseNotifications::class);

        // __() returns the key unchanged, so the row is still readable rather
        // than rendering an empty title.
        $this->assertSame(
            'admin.notifications.does_not_exist',
            $component->instance()->getNotification($admin->notifications()->sole())->getTitle(),
        );
    }

    private function notificationFor(string $ref): DatabaseNotification
    {
        return DatabaseNotification::query()->where('data->lead_ref', $ref)->sole();
    }
}
