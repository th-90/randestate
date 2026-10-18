<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            GovernorateSeeder::class,
            PropertyTypeSeeder::class,
            SiteSettingSeeder::class,
            PropertySeeder::class,
        ]);

        // DLS registry (tablecodingvillages.xlsx) — the admin form's location
        // source. Needs the governorates above for the governorate mapping;
        // warns and continues if the file is absent.
        Artisan::call('dls:import');
    }
}
