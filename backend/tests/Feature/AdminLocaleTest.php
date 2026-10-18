<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The EN/AR toggle: GET /admin/locale/{locale} stores the choice,
 * SetSessionLocale (web group + panel stack) applies it to later requests,
 * and Filament flips the lang off the app locale. Direction stays LTR in
 * both languages (lang/vendor/filament-panels/ar/layout.php override) so
 * the topbar and sidebar never move when the language is toggled.
 */
class AdminLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_switching_to_english_renders_an_ltr_english_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/locale/en')
            ->assertRedirect(url('/admin'));

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertSuccessful();
        $response->assertSee('dir="ltr"', false);
        $response->assertSee('Welcome back');
        $response->assertSee('Switch language to English', false);

        // The distinctive-sidebar stylesheet (STYLES_AFTER render hook) must
        // be present — otherwise the panel regresses to Filament's defaults.
        $response->assertSee('--admin-sidebar', false);
        $response->assertSee('admin-locale-seg', false);
    }

    public function test_switching_to_arabic_keeps_the_layout_ltr_but_renders_arabic_strings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/locale/ar')
            ->assertRedirect(url('/admin'));

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertSuccessful();
        // Direction is pinned to LTR so the shell never jumps sides …
        $response->assertSee('dir="ltr"', false);
        $response->assertDontSee('dir="rtl"', false);
        // … while the strings still flip to Arabic.
        $response->assertSee('مرحباً بعودتك');
        $response->assertSee('العقارات');
    }

    public function test_stored_session_locale_applies_without_hitting_the_switch_route(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get('/admin')
            ->assertSee('dir="ltr"', false);
    }

    public function test_switch_route_returns_to_the_referer_on_the_same_host(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withHeaders(['Referer' => url('/admin/properties')])
            ->get('/admin/locale/en')
            ->assertRedirect(url('/admin/properties'));
    }

    public function test_switch_route_rejects_unknown_locales(): void
    {
        $this->get('/admin/locale/fr')->assertNotFound();
    }
}
