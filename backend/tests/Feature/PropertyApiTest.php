<?php

namespace Tests\Feature;

use App\Models\Governorate;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PropertyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_only_published_properties(): void
    {
        Property::factory()->create(['title' => 'Visible plot']);
        Property::factory()->unpublished()->create(['title' => 'Hidden plot']);

        $response = $this->getJson('/api/properties');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Visible plot');
    }

    public function test_it_returns_featured_properties_first(): void
    {
        Property::factory()->create(['title' => 'Ordinary']);
        $featured = Property::factory()->featured()->create(['title' => 'Featured']);

        $response = $this->getJson('/api/properties/featured');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $featured->id);
    }

    public function test_it_excludes_unfeatured_properties_from_the_featured_endpoint(): void
    {
        Property::factory()->create();

        $this->getJson('/api/properties/featured')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_it_filters_by_price_range(): void
    {
        Property::factory()->create(['price' => 50_000]);
        Property::factory()->create(['price' => 500_000]);

        // json_encode() renders a whole float as an int, so 500000.00 arrives as 500000.
        $this->getJson('/api/properties?min_price=100000&max_price=600000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.price', 500000);
    }

    public function test_it_filters_by_size_range(): void
    {
        Property::factory()->create(['size' => 150]);
        Property::factory()->create(['size' => 1200]);

        $this->getJson('/api/properties?min_size=1000')
            ->assertOk()
            ->assertJsonPath('data.0.size', 1200);
    }

    public function test_it_filters_by_property_type(): void
    {
        $residential = PropertyType::factory()->residential()->create();
        $commercial = PropertyType::factory()->commercial()->create();

        Property::factory()->create(['property_type_id' => $commercial->id]);
        $wanted = Property::factory()->create(['property_type_id' => $residential->id]);

        $this->getJson('/api/properties?property_type_id='.$residential->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $wanted->id);
    }

    public function test_it_filters_by_multiple_property_types(): void
    {
        $residential = PropertyType::factory()->residential()->create();
        $commercial = PropertyType::factory()->commercial()->create();
        $agricultural = PropertyType::factory()->create();

        $wantedRes = Property::factory()->create(['property_type_id' => $residential->id]);
        $wantedCom = Property::factory()->create(['property_type_id' => $commercial->id]);
        Property::factory()->create(['property_type_id' => $agricultural->id]);

        $response = $this->getJson(
            '/api/properties?property_type_id[]='.$residential->id.'&property_type_id[]='.$commercial->id
        )
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $ids = collect($response->json('data'))->pluck('id')->sort()->values();

        $this->assertEquals([$wantedRes->id, $wantedCom->id], $ids->all());
    }

    public function test_it_searches_free_text_across_location_fields(): void
    {
        Property::factory()->create(['title' => 'Plain listing', 'village' => 'وادي']);
        $match = Property::factory()->create(['title' => 'Match me', 'neighborhood' => 'السلط']);

        $this->getJson('/api/properties?search='.urlencode('السلط'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_it_searches_english_renderings_of_location_fields(): void
    {
        Property::factory()->create(['title' => 'Plain listing', 'village' => 'وادي']);
        $match = Property::factory()->create(['title' => 'Match me', 'neighborhood' => 'السلط']);

        // 'السلط' renders as 'Salt' (DlsName WORDS); the stored village_en /
        // neighborhood_en columns are what the search scope matches.
        $this->getJson('/api/properties?search='.urlencode('Salt'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_it_searches_english_titles_and_descriptions(): void
    {
        $match = Property::factory()->create(['title' => 'أرض للبيع', 'title_en' => 'Land for sale']);
        Property::factory()->create(['title' => 'أخرى', 'title_en' => 'Another one']);

        $this->getJson('/api/properties?search='.urlencode('Land for sale'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);

        $desc = Property::factory()->create(['description_en' => 'Corner plot with a view']);
        $this->getJson('/api/properties?search='.urlencode('Corner plot'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $desc->id);
    }

    public function test_it_sorts_by_allow_listed_keys(): void
    {
        $cheap = Property::factory()->create(['price' => 10_000]);
        $pricey = Property::factory()->create(['price' => 900_000]);

        $this->getJson('/api/properties?sort=price_asc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $cheap->id);

        $this->getJson('/api/properties?sort=price_desc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $pricey->id);
    }

    public function test_descending_sorts_emit_a_real_direction(): void
    {
        // Regression: orderBy('-price') emits `order by "-price" asc`, which sorts
        // on a constant — arbitrary rows on SQLite, `Unknown column` on MySQL.
        foreach (['price_desc', 'size_desc', 'newest', 'popular'] as $sort) {
            Property::factory()->create();

            DB::enableQueryLog();
            $this->getJson('/api/properties?sort='.$sort)->assertOk();
            DB::disableQueryLog();

            $ordered = array_values(array_filter(
                DB::getQueryLog(),
                fn ($q) => str_contains($q['query'], 'from "properties"') && str_contains($q['query'], 'order by'),
            ));

            $this->assertNotEmpty($ordered, "No ordered query for sort={$sort}.");
            $this->assertStringNotContainsString(
                '"-',
                $ordered[array_key_last($ordered)]['query'],
                "sort={$sort} leaked a '-column' identifier into the SQL.",
            );
        }
    }

    public function test_it_exposes_resolvable_image_urls(): void
    {
        // Storage::fake()->put() returns a file id, not the stored path, so the
        // paths are set directly. url() does not require the file to exist.
        $property = Property::factory()->create([
            'image' => 'properties/cover.jpg',
            'images' => ['properties/cover.jpg', 'properties/second.jpg'],
        ]);

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.image', url('/storage/properties/cover.jpg'))
            ->assertJsonPath('data.images', [
                url('/storage/properties/cover.jpg'),
                url('/storage/properties/second.jpg'),
            ]);
    }

    public function test_the_cover_falls_back_to_the_first_gallery_image(): void
    {
        $property = Property::factory()->create([
            'image' => null,
            'images' => ['properties/only.jpg'],
        ]);

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.image', url('/storage/properties/only.jpg'));
    }

    public function test_an_absolute_image_path_is_passed_through_untouched(): void
    {
        $property = Property::factory()->create([
            'image' => 'https://cdn.example.com/land/plot-7.jpg',
            'images' => [],
        ]);

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.image', 'https://cdn.example.com/land/plot-7.jpg');
    }

    public function test_it_exposes_responsive_variants_keyed_by_the_exact_image_urls(): void
    {
        // Demo images are generated as base + `-480` siblings; the map keys
        // must match the `image`/`images` strings exactly (contract:
        // audits/2026-10-15-api-designer-responsive-images.md).
        $property = Property::factory()->create([
            'image' => '/properties/p15-1.jpg',
            'images' => ['/properties/p15-1.jpg', '/properties/p15-2.jpg'],
        ]);

        $response = $this->getJson('/api/properties/'.$property->slug);

        $response->assertOk();
        $this->assertSame([
            '/properties/p15-1.jpg' => ['480' => '/properties/p15-1-480.jpg', '960' => '/properties/p15-1.jpg'],
            '/properties/p15-2.jpg' => ['480' => '/properties/p15-2-480.jpg', '960' => '/properties/p15-2.jpg'],
        ], $response->json('data.image_variants'));
    }

    public function test_uploads_without_variants_get_an_empty_variant_object(): void
    {
        // Real Filament uploads have ULID names and no variants; they must get
        // an empty *object* (never `[]`, never a guessed -480 URL).
        $property = Property::factory()->create([
            'image' => 'properties/cover.jpg',
            'images' => [],
        ]);

        $response = $this->getJson('/api/properties/'.$property->slug);

        $response->assertOk();

        $payload = json_decode($response->getContent());
        $this->assertIsObject($payload->data->image_variants);
        $this->assertEquals([], (array) $payload->data->image_variants);
    }

    public function test_a_listing_without_media_returns_nulls_rather_than_raw_paths(): void
    {
        $property = Property::factory()->create(['image' => null, 'images' => []]);

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.image', null)
            ->assertJsonPath('data.images', []);
    }

    public function test_it_breaks_sort_ties_deterministically_for_pagination(): void
    {
        // Three listings share a price: pagination must not repeat or skip rows.
        $tieIds = Property::factory()->count(3)->create(['price' => 500_000])->pluck('id')->all();

        $seen = [];

        foreach ([1, 2, 3] as $page) {
            $response = $this->getJson('/api/properties?sort=price_asc&per_page=1&page='.$page);

            $response->assertOk();
            $seen = array_merge($seen, array_column($response->json('data'), 'id'));
        }

        $this->assertSame($tieIds, $seen);
        $this->assertSame($tieIds, array_unique($seen), 'Paginated ties must not repeat rows.');
    }

    public function test_an_unknown_sort_key_falls_back_instead_of_erroring(): void
    {
        Property::factory()->create();

        $this->getJson('/api/properties?sort=id;DROP TABLE properties')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_it_shows_a_property_by_slug_without_counting_a_view(): void
    {
        $property = Property::factory()->create(['views_count' => 0]);

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.id', $property->id);

        $this->assertSame(0, $property->fresh()->views_count);
    }

    public function test_it_counts_a_view_via_the_post_endpoint(): void
    {
        $property = Property::factory()->create(['views_count' => 0]);

        $this->postJson('/api/properties/'.$property->slug.'/view')
            ->assertOk()
            ->assertJsonPath('message', 'ok');

        $this->assertSame(1, $property->fresh()->views_count);
    }

    public function test_it_does_not_count_a_view_for_an_unpublished_property(): void
    {
        $property = Property::factory()->unpublished()->create(['views_count' => 0]);

        $this->postJson('/api/properties/'.$property->slug.'/view')->assertNotFound();

        $this->assertSame(0, $property->fresh()->views_count);
    }

    public function test_it_returns_coordinates_when_set(): void
    {
        $property = Property::factory()->create(['latitude' => 31.9539, 'longitude' => 35.9106]);

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.latitude', 31.9539)
            ->assertJsonPath('data.longitude', 35.9106);
    }

    public function test_it_returns_null_coordinates_when_unset(): void
    {
        $property = Property::factory()->create();

        $this->getJson('/api/properties/'.$property->slug)
            ->assertOk()
            ->assertJsonPath('data.latitude', null)
            ->assertJsonPath('data.longitude', null);
    }

    public function test_it_hides_an_unpublished_property_by_slug(): void
    {
        $property = Property::factory()->unpublished()->create();

        $this->getJson('/api/properties/'.$property->slug)->assertNotFound();
    }

    public function test_it_returns_404_for_an_unknown_slug(): void
    {
        $this->getJson('/api/properties/does-not-exist')->assertNotFound();
    }

    public function test_the_featured_slug_is_reserved_for_the_featured_route(): void
    {
        // A property titled "Featured" must not claim the /api/properties/featured
        // route, or its detail page becomes unreachable.
        $property = Property::factory()->create(['title' => 'Featured']);

        $this->assertNotSame('featured', $property->slug);
        $this->getJson('/api/properties/'.$property->slug)->assertOk();
        $this->getJson('/api/properties/featured')->assertOk();
    }

    public function test_it_paginates_and_caps_page_size(): void
    {
        Property::factory()->count(3)->create();

        $this->getJson('/api/properties?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3);

        // per_page is capped at 60.
        $this->getJson('/api/properties?per_page=500')->assertUnprocessable();
    }

    public function test_it_filters_by_dls_district_village_and_basin(): void
    {
        $governorate = Governorate::factory()->create();
        $match = Property::factory()->create([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1001,
            'basin_number' => 1,
        ]);
        Property::factory()->create([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1001,
            'basin_number' => 2,
        ]);
        Property::factory()->create([
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي الزرقاء',
            'village_code' => 2001,
            'basin_number' => 1,
        ]);

        $this->getJson('/api/properties?dls_district=اراضي عمان')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/properties?dls_district=اراضي عمان&village_code=1001&basin_number=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_it_eager_loads_relations_to_avoid_n_plus_one(): void
    {
        Property::factory()->count(3)->create();

        DB::enableQueryLog();

        $this->getJson('/api/properties')->assertOk();

        $queries = DB::getQueryLog();

        // 1 count + 1 page + 1 eager-load batch of 3 relations.
        $this->assertLessThanOrEqual(5, count($queries), 'Listing queries should not scale with row count.');
    }

    public function test_filter_meta_returns_max_price_and_size_of_published_properties(): void
    {
        Property::factory()->create(['price' => 100, 'size' => 50]);
        Property::factory()->create(['price' => 999_999, 'size' => 12_345]);
        // Unpublished rows must not stretch the slider bounds.
        Property::factory()->unpublished()->create(['price' => 9_999_999, 'size' => 99_999]);

        $this->getJson('/api/filters/meta')
            ->assertOk()
            ->assertJson([
                'max_price' => 999_999,
                'max_size' => 12_345,
            ]);
    }
}
