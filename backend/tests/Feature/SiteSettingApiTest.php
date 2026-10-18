<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_settings_as_a_key_value_map(): void
    {
        SiteSetting::factory()->create([
            'setting_key' => 'company_name',
            'setting_value' => 'شركة رند',
        ]);
        SiteSetting::factory()->create([
            'setting_key' => 'contact_phone',
            'setting_value' => '+962 6 000 0000',
        ]);

        $response = $this->getJson('/api/site-settings');

        $response->assertOk()
            ->assertJsonPath('company_name', 'شركة رند')
            ->assertJsonPath('contact_phone', '+962 6 000 0000');
    }

    public function test_it_returns_an_empty_map_when_no_settings_exist(): void
    {
        $response = $this->getJson('/api/site-settings');

        $response->assertOk()->assertExactJson([]);
    }

    public function test_it_does_not_expose_keys_outside_the_public_allow_list(): void
    {
        SiteSetting::factory()->create([
            'setting_key' => 'internal_api_key',
            'setting_value' => 'super-secret',
        ]);

        $response = $this->getJson('/api/site-settings');

        $response->assertOk()->assertExactJson([]);
    }

    public function test_it_refuses_a_duplicate_setting_key(): void
    {
        // setting_key is unique in the schema, so this asserts the DB guard holds.
        SiteSetting::factory()->create(['setting_key' => 'company_name', 'setting_value' => 'first']);

        $this->expectException(QueryException::class);

        SiteSetting::factory()->create(['setting_key' => 'company_name', 'setting_value' => 'second']);
    }
}
