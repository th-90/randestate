<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use App\Support\ImageUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin properties table shows the main display photo, and a placeholder
 * when that photo cannot be served from the admin's origin (the demo fixtures
 * are frontend assets, so their paths 404 here).
 */
class AdminPropertyThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_servable_upload_is_shown_as_is(): void
    {
        $relative = 'properties/'.uniqid('test', true).'.jpeg';
        $absolute = storage_path('app/public/'.$relative);
        @mkdir(dirname($absolute), 0777, true);
        file_put_contents($absolute, 'not-a-real-jpeg');

        try {
            $property = Property::factory()->create(['image' => $relative]);

            $this->assertNotNull($property->admin_image_url, 'a file on the public disk must resolve');
            $this->assertStringContainsString($relative, $property->admin_image_url);
        } finally {
            @unlink($absolute);
        }
    }

    public function test_a_dangling_path_falls_back_to_the_placeholder(): void
    {
        // The demo-fixture shape: a frontend asset path that 404s on the
        // backend origin.
        $property = Property::factory()->create(['image' => '/properties/p15-1.webp']);

        $this->assertNull($property->admin_image_url, 'a path with no file behind it must not be rendered');
    }

    public function test_a_listing_with_no_image_at_all_falls_back_to_the_placeholder(): void
    {
        $property = Property::factory()->create(['image' => null, 'images' => []]);

        $this->assertNull($property->admin_image_url);
    }

    public function test_the_properties_table_renders_the_placeholder_for_a_broken_image(): void
    {
        $admin = User::factory()->admin()->create();
        Property::factory()->create(['image' => '/properties/p15-1.webp']);

        $this->actingAs($admin)
            ->get('/admin/properties')
            ->assertSuccessful()
            ->assertSee(ImageUpload::placeholderDataUri(), false);
    }

    public function test_the_placeholder_is_a_self_contained_data_uri(): void
    {
        $uri = ImageUpload::placeholderDataUri();

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $uri);
        $this->assertStringContainsString('<svg', base64_decode(substr($uri, strlen('data:image/svg+xml;base64,'))));
    }
}
