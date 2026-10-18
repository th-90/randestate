<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Guards coordinates:fetch-dls — the path that pulls exact plot coordinates
 * from the public DLS ArcGIS staging services by cadastral reference.
 */
class FetchDlsCoordinatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fetches_coordinates_by_cadastral_reference(): void
    {
        $property = Property::factory()->create([
            'title' => 'أرض في الجبيهة',
            'village_code' => 131,
            'basin_number' => 7,
            'neighborhood_number' => null,
            'plot_number' => '15/55',
        ]);

        Http::fake([
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/*' => Http::response([
                'features' => [
                    ['geometry' => ['rings' => [[[35.8, 32.0], [35.8, 32.1], [35.9, 32.1], [35.9, 32.0]]]]],
                ],
            ]),
        ]);

        $this->artisan('coordinates:fetch-dls')
            ->assertSuccessful()
            ->expectsOutputToContain('Fetched coordinates for 1 property.');

        // Shoelace centroid of the square ring: lon 35.85, lat 32.05.
        $this->assertSame(32.05, (float) $property->fresh()->latitude);
        $this->assertSame(35.85, (float) $property->fresh()->longitude);
    }

    public function test_it_zero_pads_codes_and_accepts_a_plain_plot_number(): void
    {
        $property = Property::factory()->create([
            'title' => 'أرض في معان',
            'village_code' => 655,
            'basin_number' => 7,
            'neighborhood_number' => 3,
            'plot_number' => '154',
        ]);

        Http::fake([
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/*' => function ($request) {
                $this->assertStringContainsString(
                    "VILL_CODE='0655' AND HOD_CODE='007' AND SECTOR_CODE='003' AND PARCEL_ID='00154'",
                    $request['where'],
                );

                return Http::response([
                    'features' => [
                        ['geometry' => ['rings' => [[[35.7, 30.1], [35.7, 30.2], [35.8, 30.2], [35.8, 30.1]]]]],
                    ],
                ]);
            },
        ]);

        $this->artisan('coordinates:fetch-dls')->assertSuccessful();

        $this->assertSame(30.15, (float) $property->fresh()->latitude);
        $this->assertSame(35.75, (float) $property->fresh()->longitude);
    }

    public function test_it_falls_back_to_the_cassini_service(): void
    {
        $property = Property::factory()->create([
            'title' => 'أرض في الكرك',
            'village_code' => 554,
            'basin_number' => 1,
            'neighborhood_number' => null,
            'plot_number' => '20/60',
        ]);

        Http::fake([
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/*' => Http::response(['features' => []]),
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_Cassini_Service_STG/*' => Http::response([
                'features' => [
                    ['geometry' => ['rings' => [[[35.7, 31.1], [35.7, 31.2], [35.8, 31.2], [35.8, 31.1]]]]],
                ],
            ]),
        ]);

        $this->artisan('coordinates:fetch-dls')->assertSuccessful();

        $this->assertSame(31.15, (float) $property->fresh()->latitude);
        $this->assertSame(35.75, (float) $property->fresh()->longitude);
    }

    public function test_it_reports_unmatched_and_skipped_properties(): void
    {
        $unmatched = Property::factory()->create([
            'title' => 'لا يوجد لها قطعة',
            'village_code' => 131,
            'basin_number' => 7,
            'neighborhood_number' => null,
            'plot_number' => '15/55',
        ]);
        $skipped = Property::factory()->create([
            'title' => 'رقم قطعة غريب',
            'village_code' => 131,
            'basin_number' => 7,
            'neighborhood_number' => null,
            'plot_number' => 'قطعة 15',
        ]);

        Http::fake([
            'https://maps.dls.gov.jo/arcgis/rest/services/*' => Http::response(['features' => []]),
        ]);

        $this->artisan('coordinates:fetch-dls')
            ->assertSuccessful()
            ->expectsOutputToContain('Fetched coordinates for 0 properties.')
            ->expectsOutputToContain('1 property matched no DLS parcel')
            ->expectsOutputToContain('1 property skipped');

        $this->assertNull($unmatched->fresh()->latitude);
        $this->assertNull($skipped->fresh()->latitude);
    }

    public function test_only_missing_skips_properties_that_already_have_coordinates(): void
    {
        $hasCoords = Property::factory()->create([
            'title' => 'لها احداثيات',
            'village_code' => 131,
            'basin_number' => 7,
            'neighborhood_number' => null,
            'plot_number' => '15/55',
            'latitude' => 32.033,
            'longitude' => 35.873,
        ]);
        $missing = Property::factory()->create([
            'title' => 'بدون احداثيات',
            'village_code' => 131,
            'basin_number' => 7,
            'neighborhood_number' => null,
            'plot_number' => '16/56',
        ]);

        Http::fake([
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/*' => Http::response([
                'features' => [
                    ['geometry' => ['rings' => [[[35.8, 32.0], [35.8, 32.1], [35.9, 32.1], [35.9, 32.0]]]]],
                ],
            ]),
        ]);

        $this->artisan('coordinates:fetch-dls', ['--only-missing' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('Fetched coordinates for 1 property.');

        // The property that already had coordinates keeps its values.
        $this->assertSame(32.033, (float) $hasCoords->fresh()->latitude);
        $this->assertSame(35.873, (float) $hasCoords->fresh()->longitude);
        $this->assertSame(32.05, (float) $missing->fresh()->latitude);
    }

    public function test_it_does_nothing_when_no_property_has_a_complete_reference(): void
    {
        Property::factory()->create(['title' => 'بدون رموز', 'plot_number' => null]);

        Http::fake();

        $this->artisan('coordinates:fetch-dls')
            ->assertSuccessful()
            ->expectsOutputToContain('No properties with a complete DLS reference to fetch.');
    }

    public function test_it_warns_when_dls_credentials_are_not_configured(): void
    {
        config(['dls.coordinates.username' => null, 'dls.coordinates.password' => null]);

        Property::factory()->create([
            'title' => 'أرض بدون اعتماد',
            'village_code' => 131,
            'basin_number' => 7,
            'neighborhood_number' => null,
            'plot_number' => '15/55',
        ]);

        // What DLS returns to an anonymous caller today.
        Http::fake([
            'https://maps.dls.gov.jo/*' => Http::response(
                ['error' => ['code' => 499, 'message' => 'Token Required']],
                499,
            ),
        ]);

        $this->artisan('coordinates:fetch-dls')
            ->assertSuccessful()
            ->expectsOutputToContain('DLS credentials are not configured');
    }
}
