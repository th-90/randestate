<?php

namespace Tests\Feature;

use App\Models\Directorate;
use App\Models\DlsLocation;
use App\Models\Governorate;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_governorates_with_their_directorates(): void
    {
        $governorate = Governorate::factory()->create(['name_ar' => 'عمّان']);
        Directorate::factory()->for($governorate)->create(['name_ar' => 'ناعور']);

        $response = $this->getJson('/api/governorates');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name_ar', 'عمّان')
            ->assertJsonCount(1, 'data.0.directorates')
            ->assertJsonPath('data.0.directorates.0.name_ar', 'ناعور');
    }

    public function test_it_filters_directorates_by_governorate(): void
    {
        $amman = Governorate::factory()->create();
        $zarqa = Governorate::factory()->create();

        Directorate::factory()->for($amman)->create(['name_ar' => 'ناعور']);
        Directorate::factory()->for($zarqa)->create(['name_ar' => 'الرصيفة']);

        $response = $this->getJson('/api/directorates?governorate_id='.$amman->id);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name_ar', 'ناعور');
    }

    public function test_it_rejects_an_unknown_governorate_filter(): void
    {
        $this->getJson('/api/directorates?governorate_id=999999')->assertUnprocessable();
    }

    public function test_available_governorates_excludes_those_without_published_properties(): void
    {
        $withProperty = Governorate::factory()->create();
        $unpublishedOnly = Governorate::factory()->create();
        Property::factory()->create(['governorate_id' => $withProperty->id]);
        Property::factory()->unpublished()->create(['governorate_id' => $unpublishedOnly->id]);

        $response = $this->getJson('/api/governorates?available=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withProperty->id);
    }

    public function test_available_directorates_excludes_those_without_published_properties(): void
    {
        $governorate = Governorate::factory()->create();
        $withProperty = Directorate::factory()->for($governorate)->create();
        $unpublishedOnly = Directorate::factory()->for($governorate)->create();
        Property::factory()->create([
            'governorate_id' => $governorate->id,
            'directorate_id' => $withProperty->id,
        ]);
        Property::factory()->unpublished()->create([
            'governorate_id' => $governorate->id,
            'directorate_id' => $unpublishedOnly->id,
        ]);

        $response = $this->getJson('/api/directorates?governorate_id='.$governorate->id.'&available=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withProperty->id);
    }

    public function test_it_lists_only_active_property_types(): void
    {
        PropertyType::factory()->create(['name_ar' => 'أرض سكنية']);
        PropertyType::factory()->inactive()->create(['name_ar' => 'أرض متقادمة']);

        $response = $this->getJson('/api/property-types');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name_ar', 'أرض سكنية');
    }

    public function test_available_property_types_excludes_those_without_published_properties(): void
    {
        $withProperty = PropertyType::factory()->create();
        $unpublishedOnly = PropertyType::factory()->create();
        Property::factory()->create(['property_type_id' => $withProperty->id]);
        Property::factory()->unpublished()->create(['property_type_id' => $unpublishedOnly->id]);

        $response = $this->getJson('/api/property-types?available=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withProperty->id);
    }

    public function test_it_lists_dls_districts_for_a_governorate(): void
    {
        $governorate = Governorate::factory()->create();
        $this->dlsRow($governorate, ['district' => 'اراضي عمان']);
        $this->dlsRow($governorate, ['district' => 'اراضي الزرقاء']);

        $response = $this->getJson('/api/dls/districts?governorate_id='.$governorate->id);

        $response->assertOk()->assertJsonCount(2, 'data');
        $this->assertContains(['district' => 'اراضي عمان', 'district_en' => 'Amman Lands'], $response->json('data'));
        $this->assertContains(['district' => 'اراضي الزرقاء', 'district_en' => 'Zarqa Lands'], $response->json('data'));
    }

    public function test_available_dls_districts_excludes_those_without_published_properties(): void
    {
        $governorate = Governorate::factory()->create();
        $this->dlsRow($governorate, ['district' => 'اراضي عمان']);
        $this->dlsRow($governorate, ['district' => 'اراضي الزرقاء']);
        Property::factory()->create([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
        ]);

        $response = $this->getJson('/api/dls/districts?governorate_id='.$governorate->id.'&available=1');

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame([['district' => 'اراضي عمان', 'district_en' => 'Amman Lands']], $response->json('data'));
    }

    public function test_it_lists_dls_villages_with_their_codes(): void
    {
        $governorate = Governorate::factory()->create();
        $this->dlsRow($governorate, ['village' => 'عمان', 'village_code' => 1001]);
        $this->dlsRow($governorate, ['village' => 'ناعور', 'village_code' => 1002]);

        $response = $this->getJson('/api/dls/villages?governorate_id='.$governorate->id.'&district=اراضي عمان');

        $response->assertOk()->assertJsonCount(2, 'data');
        $this->assertContains(['village' => 'عمان', 'village_code' => 1001, 'village_en' => 'Amman'], $response->json('data'));
        $this->assertContains(['village' => 'ناعور', 'village_code' => 1002, 'village_en' => "Na'wr"], $response->json('data'));
    }

    public function test_available_dls_villages_excludes_those_without_published_properties(): void
    {
        $governorate = Governorate::factory()->create();
        $this->dlsRow($governorate, ['village' => 'عمان', 'village_code' => 1001]);
        $this->dlsRow($governorate, ['village' => 'ناعور', 'village_code' => 1002]);
        Property::factory()->create([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1001,
        ]);

        $response = $this->getJson('/api/dls/villages?governorate_id='.$governorate->id.'&district=اراضي عمان&available=1');

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame([['village' => 'عمان', 'village_code' => 1001, 'village_en' => 'Amman']], $response->json('data'));
    }

    public function test_it_lists_dls_basins_with_their_numbers(): void
    {
        $governorate = Governorate::factory()->create();
        $this->dlsRow($governorate, ['basin' => 'عرجان', 'basin_number' => 1]);
        $this->dlsRow($governorate, ['basin' => 'ظهر الطهطور', 'basin_number' => 2]);

        $response = $this->getJson('/api/dls/basins?governorate_id='.$governorate->id.'&district=اراضي عمان&village_code=1001');

        $response->assertOk()->assertJsonCount(2, 'data');
        $this->assertContains(['basin' => 'عرجان', 'basin_number' => 1, 'basin_en' => 'Arjan'], $response->json('data'));
        $this->assertContains(['basin' => 'ظهر الطهطور', 'basin_number' => 2, 'basin_en' => 'Zhr Al-Thtwr'], $response->json('data'));
    }

    public function test_available_dls_basins_excludes_those_without_published_properties(): void
    {
        $governorate = Governorate::factory()->create();
        $this->dlsRow($governorate, ['basin' => 'عرجان', 'basin_number' => 1]);
        $this->dlsRow($governorate, ['basin' => 'ظهر الطهطور', 'basin_number' => 2]);
        Property::factory()->create([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1001,
            'basin_number' => 1,
        ]);

        $response = $this->getJson('/api/dls/basins?governorate_id='.$governorate->id.'&district=اراضي عمان&village_code=1001&available=1');

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame([['basin' => 'عرجان', 'basin_number' => 1, 'basin_en' => 'Arjan']], $response->json('data'));
    }

    public function test_dls_endpoints_require_their_parent_filters(): void
    {
        $this->getJson('/api/dls/districts')->assertUnprocessable();
        $this->getJson('/api/dls/villages?governorate_id=1')->assertUnprocessable();
        $this->getJson('/api/dls/basins?governorate_id=1&district=اراضي عمان')->assertUnprocessable();
    }

    private function dlsRow(Governorate $governorate, array $overrides = []): void
    {
        DlsLocation::create(array_merge([
            'governorate_id' => $governorate->id,
            'dls_governorate' => 'محافظة العاصمة',
            'district' => 'اراضي عمان',
            'village' => 'عمان',
            'village_code' => 1001,
            'basin' => 'عرجان',
            'basin_number' => 1,
            'neighborhood' => 'جدول الأحياء',
            'neighborhood_number' => 1,
        ], $overrides));
    }
}
