<?php

namespace Tests\Feature;

use App\Models\DlsLocation;
use App\Models\Governorate;
use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * The public API renders in the client's language: Accept-Language picks
 * between `ar` and `en`; anything else falls back to config('app.locale'),
 * which is `ar`. The Filament panel is out of scope and untouched.
 */
class ApiLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unmatched_api_path_renders_its_404_in_english(): void
    {
        // Routing itself throws here, so only a global (pre-routing)
        // middleware can have set the locale before the renderer runs.
        $response = $this->getJson('/api/does-not-exist', ['Accept-Language' => 'en']);

        $response->assertNotFound()->assertExactJson(['message' => 'Not found.']);
        $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $response->getContent());
    }

    public function test_a_region_subtag_collapses_to_the_primary_language(): void
    {
        $this->getJson('/api/properties/not-a-real-slug', ['Accept-Language' => 'en-US,en;q=0.9'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);
    }

    public function test_validation_errors_render_in_english(): void
    {
        $response = $this->postJson('/api/contacts', [], ['Accept-Language' => 'en']);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.first_name.0', 'The first name field is required.');

        // The envelope's `message` is the error summary: English first error,
        // then the framework's "(and N more errors)" suffix.
        $this->assertStringStartsWith('The first name field is required.', $response->json('message'));
    }

    public function test_the_arabic_validation_summary_suffix_is_arabic(): void
    {
        // ValidationException::summarize() calls choice() with a bare key, so
        // the "(and N more errors)" tail resolves through lang/ar.json and not
        // lang/ar/validation.php. Without it every Arabic 422 summary ends in
        // English even though the field messages are Arabic.
        $response = $this->postJson('/api/contacts', []);

        $response->assertUnprocessable();
        $this->assertMatchesRegularExpression('/\(و\d+ أخطاء أخرى\)$/u', $response->json('message'));
        $this->assertStringNotContainsString('more error', $response->json('message'));
    }

    public function test_an_inverted_price_range_reports_english_attribute_names(): void
    {
        $response = $this->postJson('/api/property-requests', [
            'first_name' => 'Layla',
            'last_name' => 'Ahmad',
            'email' => 'laila@example.com',
            'min_price' => 500000,
            'max_price' => 100000,
        ], ['Accept-Language' => 'en']);

        $response->assertUnprocessable()->assertJsonPath(
            'errors.max_price.0',
            'The maximum price must be greater than or equal to the minimum price.',
        );
    }

    public function test_lead_success_messages_render_in_english(): void
    {
        $type = PropertyType::factory()->create();
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create(['governorate_id' => $governorate->id, 'district' => 'اراضي عمان']);
        $headers = ['Accept-Language' => 'en'];

        $this->postJson('/api/contacts', [
            'first_name' => 'Sara',
            'last_name' => 'Ahmad',
            'email' => 'sara@example.com',
            'subject' => 'Question',
            'message' => 'Hello',
        ], $headers)->assertCreated()->assertJsonPath('message', 'Your message has been received.');

        $this->postJson('/api/newsletter', [
            'email' => 'reader@example.com',
        ], $headers)->assertCreated()->assertJsonPath('message', 'Subscribed successfully.');

        $this->postJson('/api/entrustments', [
            'first_name' => 'Mohammad',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'property_type_id' => $type->id,
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'size' => 600,
            'description' => 'Selling this land.',
        ], $headers)->assertCreated()->assertJsonPath('message', 'Your offer has been received.');

        $this->postJson('/api/property-requests', [
            'first_name' => 'Layla',
            'last_name' => 'Ahmad',
            'email' => 'laila@example.com',
            'min_price' => 100000,
            'max_price' => 300000,
        ], $headers)->assertCreated()->assertJsonPath('message', 'Your request has been received.');
    }

    public function test_a_throttled_lead_post_returns_an_english_429(): void
    {
        // The leads limiter allows 10 per hour per IP; the 11th is rejected.
        foreach (range(1, 10) as $ignored) {
            $this->postJson('/api/newsletter', ['email' => 'reader'.fake()->unique()->numberBetween(1, 999999).'@example.com'], [
                'Accept-Language' => 'en',
            ])->assertCreated();
        }

        $response = $this->postJson('/api/newsletter', ['email' => 'blocked@example.com'], [
            'Accept-Language' => 'en',
        ]);

        $response->assertStatus(429);
        $this->assertTrue($response->headers->has('Retry-After'));
        $this->assertSame('Too many requests. Please try again later.', $response->json('message'));
    }

    public function test_a_500_renders_in_english(): void
    {
        Route::get('/api/__boom-locale', function (): void {
            throw new RuntimeException('secret internal detail');
        });

        $this->getJson('/api/__boom-locale', ['Accept-Language' => 'en'])
            ->assertStatus(500)
            ->assertExactJson(['message' => 'Server error.']);
    }

    public function test_an_unsupported_language_falls_back_to_the_default_locale(): void
    {
        $this->getJson('/api/does-not-exist', ['Accept-Language' => 'fr'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'غير موجود.']);
    }

    public function test_a_missing_header_falls_back_to_the_default_locale(): void
    {
        $this->getJson('/api/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['message' => 'غير موجود.']);
    }

    public function test_an_arabic_region_subtag_keeps_arabic(): void
    {
        $this->getJson('/api/does-not-exist', ['Accept-Language' => 'ar-JO'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'غير موجود.']);
    }
}
