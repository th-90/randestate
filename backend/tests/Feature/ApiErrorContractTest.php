<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * API error responses must be stable and must never expose internals — even
 * when APP_DEBUG is on, which it is in .env.
 */
class ApiErrorContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unknown_property_returns_a_stable_404_envelope(): void
    {
        $this->getJson('/api/properties/not-a-real-slug')
            ->assertNotFound()
            ->assertExactJson(['message' => 'غير موجود.']);
    }

    public function test_an_unpublished_property_uses_the_same_404_as_a_missing_one(): void
    {
        // Otherwise "this exists but is hidden" leaks from the response body.
        $property = Property::factory()->unpublished()->create();

        $hidden = $this->getJson('/api/properties/'.$property->slug);
        $missing = $this->getJson('/api/properties/'.$property->slug.'x');

        $hidden->assertNotFound();
        $missing->assertNotFound();
        $this->assertSame($hidden->json(), $missing->json());
    }

    public function test_api_errors_never_leak_framework_internals(): void
    {
        foreach (['trace', 'file', 'line', 'exception', 'previous', 'SQLSTATE'] as $key) {
            $response = $this->getJson('/api/properties/not-a-real-slug');

            $this->assertStringNotContainsString(
                $key,
                (string) $response->getContent(),
                "API 404 leaked '{$key}'.",
            );
        }
    }

    public function test_a_500_from_api_routes_never_returns_a_stack_trace(): void
    {
        Route::get('/api/__boom', function (): void {
            throw new RuntimeException('secret internal detail: /var/www/secret.sql');
        });

        $response = $this->getJson('/api/__boom');

        $response->assertStatus(500);
        $this->assertStringNotContainsString('secret internal detail', $response->getContent());
        $this->assertStringNotContainsString('/var/www/secret.sql', $response->getContent());
        $this->assertStringNotContainsString('RuntimeException', $response->getContent());
        $this->assertSame('خطأ في الخادم.', $response->json('message'));
    }

    public function test_a_404_from_api_routes_never_returns_a_stack_trace(): void
    {
        Route::get('/api/__missing', fn () => abort(404));

        $this->getJson('/api/__missing')
            ->assertNotFound()
            ->assertExactJson(['message' => 'غير موجود.']);
    }

    public function test_the_404_body_is_identical_whether_debug_is_on_or_off(): void
    {
        $withDebug = config('app.debug');

        config(['app.debug' => true]);
        $on = $this->getJson('/api/properties/not-a-real-slug')->json();

        config(['app.debug' => false]);
        $off = $this->getJson('/api/properties/not-a-real-slug')->json();

        config(['app.debug' => $withDebug]);

        $this->assertSame($off, $on);
    }

    public function test_a_price_above_the_column_ceiling_is_rejected(): void
    {
        // decimal(12,2) caps at 9999999999.99. SQLite stores a larger value
        // silently, so only the validator stands between this and a MySQL 500.
        $this->postJson('/api/property-requests', [
            'first_name' => 'سارة',
            'last_name' => 'Ahmad',
            'email' => 'sara@example.com',
            'min_price' => 99999999999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['min_price']);
    }

    public function test_a_price_at_the_column_ceiling_is_accepted(): void
    {
        $this->postJson('/api/property-requests', [
            'first_name' => 'سارة',
            'last_name' => 'Ahmad',
            'email' => 'sara@example.com',
            'min_price' => 9999999999.99,
        ])->assertCreated();
    }

    public function test_lead_throttling_carries_retry_after(): void
    {
        foreach (range(1, 10) as $ignored) {
            $this->postJson('/api/newsletter', [
                'email' => Str::random(12).'@example.com',
            ])->assertCreated();
        }

        $response = $this->postJson('/api/newsletter', ['email' => 'blocked@example.com']);

        $response->assertStatus(429);
        $this->assertTrue($response->headers->has('Retry-After'), '429 must tell the client when to retry.');
        $this->assertSame('طلبات كثيرة جداً. حاول مرة أخرى لاحقاً.', $response->json('message'));
    }

    public function test_validation_errors_keep_the_message_errors_shape(): void
    {
        // The shared form handler depends on this exact envelope.
        $response = $this->postJson('/api/contacts', []);

        $response->assertUnprocessable();
        $this->assertArrayHasKey('errors', $response->json());
        $this->assertIsArray($response->json('errors'));

        foreach ($response->json('errors') as $messages) {
            $this->assertIsArray($messages);
        }
    }
}
