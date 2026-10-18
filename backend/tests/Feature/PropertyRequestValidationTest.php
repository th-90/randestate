<?php

namespace Tests\Feature;

use App\Models\DlsLocation;
use App\Models\Governorate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cross-field rules live in the FormRequest's `after()` hook, which only runs
 * for requests that are otherwise valid. These tests isolate that behaviour.
 */
class PropertyRequestValidationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'ليلى',
            'last_name' => 'Ahmad',
            'email' => 'laila@example.com',
            'min_price' => 100000,
            'max_price' => 300000,
            'min_size' => 400,
            'max_size' => 900,
        ], $overrides);
    }

    public function test_it_accepts_a_sane_range(): void
    {
        $this->postJson('/api/property-requests', $this->payload())->assertCreated();
    }

    public function test_it_accepts_a_range_where_min_equals_max(): void
    {
        $this->postJson('/api/property-requests', $this->payload([
            'min_price' => 200000,
            'max_price' => 200000,
        ]))->assertCreated();
    }

    public function test_it_rejects_an_inverted_price_range(): void
    {
        $this->postJson('/api/property-requests', $this->payload([
            'min_price' => 500000,
            'max_price' => 100000,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_price']);
    }

    public function test_it_rejects_an_inverted_size_range(): void
    {
        $this->postJson('/api/property-requests', $this->payload([
            'min_size' => 2000,
            'max_size' => 500,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_size']);
    }

    public function test_it_treats_omitted_bounds_as_open_ended(): void
    {
        $payload = $this->payload();
        unset($payload['min_price'], $payload['max_price']);

        $this->postJson('/api/property-requests', $payload)->assertCreated();
    }

    public function test_it_rejects_a_negative_min_price(): void
    {
        $this->postJson('/api/property-requests', $this->payload(['min_price' => -1]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['min_price']);
    }

    public function test_it_accepts_a_structured_dls_location(): void
    {
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
            'village_code' => 1234,
            'basin_number' => 7,
        ]);

        $this->postJson('/api/property-requests', $this->payload([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1234,
            'basin_number' => 7,
        ]))->assertCreated();
    }

    public function test_it_accepts_a_governorate_alone(): void
    {
        // A buyer may know only the governorate — every level below is optional.
        $governorate = Governorate::factory()->create();

        $this->postJson('/api/property-requests', $this->payload([
            'governorate_id' => $governorate->id,
        ]))->assertCreated();
    }

    public function test_it_rejects_a_district_without_a_governorate(): void
    {
        $this->postJson('/api/property-requests', $this->payload([
            'dls_district' => 'اراضي عمان',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['governorate_id']);
    }

    public function test_it_rejects_a_village_without_a_district(): void
    {
        $governorate = Governorate::factory()->create();

        $this->postJson('/api/property-requests', $this->payload([
            'governorate_id' => $governorate->id,
            'village_code' => 1234,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dls_district']);
    }

    public function test_it_rejects_a_basin_without_a_village(): void
    {
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
        ]);

        $this->postJson('/api/property-requests', $this->payload([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'basin_number' => 7,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['village_code']);
    }

    public function test_it_rejects_a_district_from_another_governorate(): void
    {
        $governorate = Governorate::factory()->create();
        $other = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $other->id,
            'district' => 'اراضي اربد',
        ]);

        $this->postJson('/api/property-requests', $this->payload([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي اربد',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dls_district']);
    }

    public function test_it_rejects_a_village_from_another_district(): void
    {
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
            'village_code' => 1234,
        ]);

        $this->postJson('/api/property-requests', $this->payload([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 9999,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['village_code']);
    }

    public function test_it_rejects_a_basin_from_another_village(): void
    {
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
            'village_code' => 1234,
            'basin_number' => 7,
        ]);

        $this->postJson('/api/property-requests', $this->payload([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1234,
            'basin_number' => 8,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['basin_number']);
    }

    public function test_it_rejects_a_non_integer_property_type(): void
    {
        // Rule::exists accepts arrays and would otherwise reach the insert as
        // an array -> 500. The `integer` rule rejects it first.
        $this->postJson('/api/property-requests', $this->payload([
            'property_type_id' => [1],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['property_type_id']);
    }
}
