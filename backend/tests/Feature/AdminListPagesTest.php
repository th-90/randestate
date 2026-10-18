<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Entrustment;
use App\Models\Newsletter;
use App\Models\Property;
use App\Models\PropertyRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regression: a Filament v2-style defaultSort('-created_at') made v5 emit
 * `order by \`-created_at\`` — an unknown column on MySQL (500). The suite
 * runs on sqlite, which silently accepts the malformed identifier, so the
 * guard inspects the SQL itself rather than the response status: an empty
 * table never runs the sorted select, so each resource gets a row first.
 */
class AdminListPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_list_page_renders_without_a_raw_sort_prefix_in_sql(): void
    {
        $admin = User::factory()->admin()->create();

        Property::factory()->create();
        Contact::factory()->create();
        Newsletter::factory()->create();
        PropertyRequest::factory()->create();
        Entrustment::factory()->create();

        $paths = [
            'properties',
            'contacts',
            'newsletters',
            'property-requests',
            'entrustments',
            'directorates',
            'governorates',
            'property-types',
            'site-settings',
        ];

        foreach ($paths as $path) {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $this->actingAs($admin)
                ->get('/admin/'.$path)
                ->assertSuccessful();

            $bad = collect(DB::getQueryLog())
                ->pluck('query')
                ->filter(fn (string $query): bool => str_contains($query, '-created_at'));

            DB::disableQueryLog();

            $this->assertTrue(
                $bad->isEmpty(),
                "SQL for /admin/{$path} contains a raw '-' sort prefix: {$bad->first()}"
            );
        }
    }
}
