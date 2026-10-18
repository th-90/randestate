<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * `User::canAccessPanel()` gates /admin on the is_admin flag, so a plain
 * authenticated account must be rejected even with a valid session.
 */
class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_non_admin_user_cannot_reach_the_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect();
    }

    public function test_an_admin_user_can_reach_the_panel(): void
    {
        $user = User::factory()->admin()->create();

        $this->assertTrue($user->fresh()->is_admin);

        $this->actingAs($user)->get('/admin')->assertSuccessful();
    }

    public function test_is_admin_cannot_be_mass_assigned(): void
    {
        // Guards against privilege escalation if request data ever reaches fill().
        $user = User::create([
            'name' => 'Mallory',
            'email' => 'mallory@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->assertFalse($user->fresh()->is_admin);
        $this->assertDatabaseHas('users', ['email' => 'mallory@example.com', 'is_admin' => false]);
    }

    public function test_can_access_panel_reflects_the_flag(): void
    {
        $panel = Filament::getPanel('admin');

        $admin = User::factory()->admin()->create();
        $plain = User::factory()->create();

        $this->assertTrue($admin->canAccessPanel($panel));
        $this->assertFalse($plain->canAccessPanel($panel));
    }
}
