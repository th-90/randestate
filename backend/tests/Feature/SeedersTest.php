<?php

namespace Tests\Feature;

use App\Models\Directorate;
use App\Models\Governorate;
use App\Models\PropertyType;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\GovernorateSeeder;
use Database\Seeders\PropertyTypeSeeder;
use Database\Seeders\SiteSettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards against the class of deploy-time failure that only surfaces on a fresh
 * production migrate --seed: unknown columns, missing unique keys, bad relations.
 */
class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_twelve_jordanian_governorates(): void
    {
        $this->seed(GovernorateSeeder::class);

        $this->assertSame(12, Governorate::count());
    }

    public function test_every_governorate_seeder_is_idempotent(): void
    {
        $this->seed(GovernorateSeeder::class);
        $directorates = Directorate::count();
        $this->assertGreaterThan(0, $directorates);

        $this->seed(GovernorateSeeder::class);
        $this->seed(GovernorateSeeder::class);

        $this->assertSame(12, Governorate::count());
        $this->assertSame($directorates, Directorate::count());
    }

    public function test_directorates_do_not_duplicate_within_a_governorate(): void
    {
        $this->seed(GovernorateSeeder::class);

        $duplicates = Directorate::query()
            ->selectRaw('governorate_id, name_ar, count(*) as n')
            ->groupBy('governorate_id', 'name_ar')
            ->having('n', '>', 1)
            ->get();

        $this->assertCount(0, $duplicates);
    }

    public function test_directorates_belong_to_their_governorate(): void
    {
        $this->seed(GovernorateSeeder::class);

        $zarqa = Governorate::where('name_ar', 'الزرقاء')->firstOrFail();

        $this->assertTrue($zarqa->directorates->contains('name_ar', 'الرصيفة'));
    }

    public function test_it_seeds_property_types_without_violating_the_unique_name(): void
    {
        $this->seed(PropertyTypeSeeder::class);

        $this->assertGreaterThan(0, PropertyType::count());
        $this->assertSame(PropertyType::count(), PropertyType::distinct()->count('name_ar'));
    }

    public function test_property_type_seeding_is_idempotent(): void
    {
        $this->seed(PropertyTypeSeeder::class);
        $count = PropertyType::count();

        $this->seed(PropertyTypeSeeder::class);

        $this->assertSame($count, PropertyType::count());
    }

    public function test_it_seeds_site_settings_as_a_key_value_map(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $this->assertGreaterThan(0, SiteSetting::count());

        $map = SiteSetting::pluck('setting_value', 'setting_key');

        $this->assertArrayHasKey('company_name', $map);
        $this->assertNotSame('', $map['company_name']);
    }

    public function test_site_setting_seeding_is_idempotent(): void
    {
        $this->seed(SiteSettingSeeder::class);
        $count = SiteSetting::count();

        $this->seed(SiteSettingSeeder::class);

        $this->assertSame($count, SiteSetting::count());
    }

    public function test_it_creates_an_admin_user_that_can_reach_the_panel(): void
    {
        $this->seed(AdminUserSeeder::class);

        $admin = User::firstOrFail();

        $this->assertTrue($admin->is_admin);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue($admin->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_admin_seeding_is_idempotent(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::count());
    }

    public function test_the_full_seeder_runs_end_to_end(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(12, Governorate::count());
        $this->assertGreaterThan(0, PropertyType::count());
        $this->assertGreaterThan(0, SiteSetting::count());
        $this->assertSame(1, User::count());
    }

    public function test_the_full_seeder_runs_twice_without_error(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(12, Governorate::count());
        $this->assertSame(1, User::count());
    }
}
