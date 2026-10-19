<?php

namespace Tests\Feature;

use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\Schemas\PropertyForm;
use App\Models\DlsLocation;
use App\Models\Governorate;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\GovernorateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Guards the DLS import path (xlsx parsing, governorate mapping, code
 * integrity) and the admin form's dependent dropdown cascade:
 * governorate → district → village → basin → neighborhood dropdowns.
 */
class DlsImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_the_dls_registry_from_the_project_xlsx(): void
    {
        $this->seed(GovernorateSeeder::class);

        $this->artisan('dls:import')->assertSuccessful();

        // The source file has 12k+ rows; assert a floor, not the exact count,
        // so adding rows upstream does not break the suite.
        $this->assertGreaterThan(10000, DlsLocation::count());

        // Spot row from tablecodingvillages.xlsx (first data row).
        $this->assertDatabaseHas('dls_locations', [
            'dls_governorate' => 'محافظة العاصمة',
            'district' => 'اراضي عمان',
            'village' => 'عمان',
            'village_code' => 1,
            'basin' => 'عرجان',
            'basin_number' => 1,
            'neighborhood' => 'جدول الأحياء',
            'neighborhood_number' => 0,
        ]);

        // The DLS governorate resolved to the site governorate powering filters.
        $row = DlsLocation::query()
            ->where('village', 'عمان')
            ->where('basin', 'عرجان')
            ->where('basin_number', 1)
            ->firstOrFail();
        $this->assertSame('عمّان', $row->governorate->name_ar);
    }

    public function test_import_is_idempotent(): void
    {
        $this->seed(GovernorateSeeder::class);

        $this->artisan('dls:import')->assertSuccessful();
        $count = DlsLocation::count();

        $this->artisan('dls:import')->assertSuccessful();
        $this->assertSame($count, DlsLocation::count());
    }

    public function test_cascade_options_follow_the_parent_selection(): void
    {
        $this->seed(GovernorateSeeder::class);
        $this->artisan('dls:import');

        // No parent, no options — children stay empty until chosen.
        $this->assertNotSame([], PropertyForm::governorateOptions());
        $this->assertSame([], PropertyForm::districtOptions(null));
        $this->assertSame([], PropertyForm::districtOptions(''));
        $this->assertSame([], PropertyForm::villageOptions('محافظة العاصمة', null));
        $this->assertSame([], PropertyForm::basinOptions('محافظة العاصمة', 'اراضي عمان', null));
        $this->assertSame([], PropertyForm::neighborhoodOptions('محافظة العاصمة', 'اراضي عمان', 1, null));

        $governorates = PropertyForm::governorateOptions();
        $this->assertSame(array_unique($governorates), $governorates);

        $governorate = 'محافظة العاصمة';
        $this->assertArrayHasKey($governorate, $governorates);

        $districts = PropertyForm::districtOptions($governorate);
        $this->assertNotEmpty($districts);
        $this->assertSame(array_unique($districts), $districts);
        $this->assertArrayNotHasKey($governorate, $districts, 'other governorates leak in');

        $district = array_key_first($districts);
        $villages = PropertyForm::villageOptions($governorate, $district);
        $this->assertNotEmpty($villages);
        $this->assertSame(array_unique($villages), $villages);
        $this->assertContainsOnly('integer', array_keys($villages));

        $villageCode = array_key_first($villages);
        $basins = PropertyForm::basinOptions($governorate, $district, $villageCode);
        $this->assertNotEmpty($basins);
        foreach ($basins as $key => $label) {
            $this->assertStringContainsString('|', $key, 'basin key must be number|name');
            $this->assertStringEndsWith(')', $label);
        }

        $basinKey = array_key_first($basins);
        $neighborhoods = PropertyForm::neighborhoodOptions($governorate, $district, $villageCode, $basinKey);
        $this->assertNotEmpty($neighborhoods);
        $this->assertSame(array_unique($neighborhoods), $neighborhoods);
        foreach ($neighborhoods as $key => $label) {
            $this->assertStringContainsString('|', $key, 'neighborhood key must be number|name');
            $this->assertStringEndsWith(')', $label);
        }
    }

    public function test_same_named_villages_stay_selectable_by_code(): void
    {
        $this->seed(GovernorateSeeder::class);
        $this->artisan('dls:import');

        // Find a district where one village name carries two codes (26 exist).
        $dupe = DlsLocation::query()
            ->selectRaw('dls_governorate, district, village')
            ->groupBy('dls_governorate', 'district', 'village')
            ->havingRaw('COUNT(DISTINCT village_code) > 1')
            ->firstOrFail();

        $options = PropertyForm::villageOptions($dupe->dls_governorate, $dupe->district);

        $sameLabel = array_filter(
            $options,
            fn (string $label): bool => str_starts_with($label, $dupe->village.' ('),
        );

        $this->assertGreaterThan(1, count($sameLabel),
            'same-named villages must appear as separate code-keyed options');
        $this->assertCount(count($sameLabel), array_unique(array_keys($sameLabel)));
    }

    public function test_resolve_dls_fills_the_stored_location_columns(): void
    {
        $this->seed(GovernorateSeeder::class);
        $this->artisan('dls:import');

        $row = DlsLocation::query()->orderBy('id')->firstOrFail();

        // Livewire hands the select states back as strings.
        $data = PropertyForm::resolveDls([
            'title' => 'Demo',
            'dls_governorate' => $row->dls_governorate,
            'dls_district' => $row->district,
            'dls_village' => (string) $row->village_code,
            'dls_basin' => $row->basin_number.'|'.$row->basin,
            'dls_neighborhood' => $row->neighborhood_number.'|'.$row->neighborhood,
            'directorate_id' => 7,
        ]);

        // dls_district is also the stored column name, so it stays (with the
        // same value); the other cascade keys are form state and must go.
        foreach (['dls_governorate', 'dls_village', 'dls_basin', 'dls_neighborhood'] as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
        $this->assertSame($row->governorate_id, $data['governorate_id']);
        $this->assertSame($row->district, $data['dls_district']);
        $this->assertSame($row->village, $data['village']);
        $this->assertSame($row->village_code, $data['village_code']);
        $this->assertSame($row->basin, $data['basin']);
        $this->assertSame($row->basin_number, $data['basin_number']);
        $this->assertSame($row->neighborhood, $data['neighborhood']);
        $this->assertSame($row->neighborhood_number, $data['neighborhood_number']);
        $this->assertNull($data['directorate_id'], 'DLS location model blanks the site directorate');
        $this->assertSame('Demo', $data['title']);
    }

    public function test_resolve_dls_passes_a_legacy_edit_through_untouched(): void
    {
        $data = PropertyForm::resolveDls([
            'title' => 'Price fix',
            'dls_governorate' => null,
            'dls_district' => null,
            'dls_village' => null,
            'dls_basin' => null,
            'dls_neighborhood' => null,
            'governorate_id' => 3,
            'village' => 'unchanged',
        ]);

        $this->assertSame([
            'title' => 'Price fix',
            'governorate_id' => 3,
            'village' => 'unchanged',
        ], $data);
    }

    public function test_resolve_dls_rejects_a_combination_matching_no_row(): void
    {
        $this->expectException(ValidationException::class);

        PropertyForm::resolveDls([
            'dls_governorate' => 'محافظة العاصمة',
            'dls_district' => 'اراضي عمان',
            'dls_village' => 1,
            'dls_basin' => '1|عرجان',
            'dls_neighborhood' => '999999|does not exist',
        ]);
    }

    public function test_resolve_dls_rejects_a_half_finished_cascade(): void
    {
        $this->expectException(ValidationException::class);

        PropertyForm::resolveDls(['dls_governorate' => 'محافظة العاصمة']);
    }

    public function test_saving_then_reopening_rebuilds_the_same_cascade(): void
    {
        $this->seed(GovernorateSeeder::class);
        $this->artisan('dls:import');

        $row = DlsLocation::query()->orderBy('id')->firstOrFail();

        $saved = PropertyForm::resolveDls([
            'title' => 'Round trip',
            'dls_governorate' => $row->dls_governorate,
            'dls_district' => $row->district,
            'dls_village' => (string) $row->village_code,
            'dls_basin' => $row->basin_number.'|'.$row->basin,
            'dls_neighborhood' => $row->neighborhood_number.'|'.$row->neighborhood,
        ]);
        $property = Property::factory()->create($saved);

        $this->assertSame([
            'dls_governorate' => $row->dls_governorate,
            'dls_district' => $row->district,
            'dls_village' => $row->village_code,
            'dls_basin' => $row->basin_number.'|'.$row->basin,
            'dls_neighborhood' => $row->neighborhood_number.'|'.$row->neighborhood,
        ], PropertyForm::prefillDls($property));
    }

    public function test_a_pre_dls_row_prefills_nothing(): void
    {
        // The seeded demo rows carry no DLS codes.
        $property = Property::factory()->create([
            'governorate_id' => Governorate::factory()->create()->id,
        ]);

        $this->assertSame([], PropertyForm::prefillDls($property));
    }

    public function test_same_named_neighborhoods_stay_selectable_by_number(): void
    {
        $this->seed(GovernorateSeeder::class);
        $this->artisan('dls:import');

        // Find a basin where one neighborhood name carries two numbers (26 exist).
        $dupe = DlsLocation::query()
            ->selectRaw('dls_governorate, district, village_code, basin_number, basin, neighborhood')
            ->groupBy('dls_governorate', 'district', 'village_code', 'basin_number', 'basin', 'neighborhood')
            ->havingRaw('COUNT(DISTINCT neighborhood_number) > 1')
            ->firstOrFail();

        $options = PropertyForm::neighborhoodOptions(
            $dupe->dls_governorate,
            $dupe->district,
            $dupe->village_code,
            $dupe->basin_number.'|'.$dupe->basin,
        );

        $sameLabel = array_filter(
            $options,
            fn (string $label): bool => str_starts_with($label, $dupe->neighborhood.' ('),
        );

        $this->assertGreaterThan(1, count($sameLabel),
            'same-named neighborhoods must appear as separate number|name options');
    }

    public function test_the_admin_property_pages_render_the_dls_selector(): void
    {
        $this->seed(GovernorateSeeder::class);
        $this->artisan('dls:import');
        $admin = User::factory()->admin()->create();

        // The form labels follow the session locale (the EN/AR toggle): the
        // default locale here is ar, so assert Arabic, then flip to en and
        // assert the English copy.
        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get('/admin/properties/create')
            ->assertSuccessful()
            ->assertSee('محافظة دائرة الأراضي')
            ->assertSee('الحي')
            ->assertSee('رقم القطعة')
            ->assertSee('جلب الإحداثيات من دائرة الأراضي');

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get('/admin/properties/create')
            ->assertSuccessful()
            ->assertSee('DLS governorate')
            ->assertSee('Neighborhood')
            ->assertSee('Plot number')
            ->assertSee('Fetch coordinates from DLS');

        // Route key is the slug (see Property::getRouteKeyName).
        $property = Property::factory()->create([
            'governorate_id' => Governorate::firstOrFail()->id,
            'slug' => 'dls-render-smoke-test',
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get('/admin/properties/'.$property->slug.'/edit')
            ->assertSuccessful()
            ->assertSee('DLS governorate');
    }

    /**
     * `->default()` only fills a field that has no state, so on edit it never
     * runs for the four DLS selects (they are not columns and arrive empty).
     * This asserts the actual fill state, which the render test above cannot
     * see — it only checks that the label renders.
     *
     * The fixture is built inline rather than via `dls:import` so the test
     * stays fast and hermetic — it needs a single cascade row, not the 12k-row
     * bulk import (which lives at storage/app/private/dls/tablecodingvillages.xlsx).
     */
    public function test_editing_a_property_prefills_the_form_only_dls_fields(): void
    {
        $this->seed(GovernorateSeeder::class);
        $admin = User::factory()->admin()->create();

        $governorate = Governorate::firstOrFail();
        DlsLocation::create([
            'dls_governorate' => 'محافظة الزرقاء',
            'district' => 'اراضي الرصيفه',
            'village' => 'الرصيفه',
            'village_code' => 382,
            'basin' => 'عوجان الشرقي',
            'basin_number' => 1,
            'neighborhood' => 'جدول الأحياء',
            'neighborhood_number' => 0,
            'governorate_id' => $governorate->id,
        ]);

        $property = Property::factory()->create(PropertyForm::resolveDls([
            'title' => 'Prefill smoke test',
            'slug' => 'dls-prefill-smoke-test',
            'governorate_id' => $governorate->id,
            'dls_governorate' => 'محافظة الزرقاء',
            'dls_district' => 'اراضي الرصيفه',
            'dls_village' => '382',
            'dls_basin' => '1|عوجان الشرقي',
            'dls_neighborhood' => '0|جدول الأحياء',
        ]));

        $expected = PropertyForm::prefillDls($property);
        $this->assertNotEmpty($expected, 'Fixture must prefill a full cascade.');

        $this->actingAs($admin)
            ->withSession(['locale' => 'en']);

        // Filament resolves the edit record by route key (Property::getRouteKeyName = slug).
        Livewire::test(EditProperty::class, ['record' => $property->slug])
            ->assertFormSet([
                'dls_governorate' => $expected['dls_governorate'],
                'dls_district' => $expected['dls_district'],
                'dls_village' => $expected['dls_village'],
                'dls_basin' => $expected['dls_basin'],
                'dls_neighborhood' => $expected['dls_neighborhood'],
            ]);
    }
}
