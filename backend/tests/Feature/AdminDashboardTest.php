<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Newsletter;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The dashboard must greet, summarise and list. Every assertion targets a
 * string that appears nowhere else in the admin (navigation groups, resource
 * labels are avoided) so a widget that stops rendering actually fails this
 * test instead of passing vacuously.
 */
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_renders_greeting_stats_and_recent_listings(): void
    {
        $admin = User::factory()->admin()->create();
        $property = Property::factory()->create(['title' => 'Seeded dashboard listing']);
        Contact::factory()->create();
        Newsletter::factory()->create();

        // The toggle can render the dashboard in Arabic; this test asserts
        // the English copy deck, so pin the session locale explicitly.
        $response = $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get('/admin');

        $response->assertSuccessful();

        // Greeting band (custom widget blade).
        $response->assertSee('Welcome back');
        $response->assertSee('Manage listings, leads and settings from one place.');

        // Stats overview — card descriptions unique to the dashboard widgets.
        $response->assertSee('shown on the homepage');
        $response->assertSee('wanted ads from visitors');
        $response->assertSee('newsletter list');

        // Recent listings table — heading derived from the widget class name.
        $response->assertSee('Recent Listings');
        $response->assertSee($property->title);
    }
}
