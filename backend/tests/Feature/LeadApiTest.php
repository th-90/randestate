<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\DlsLocation;
use App\Models\Entrustment;
use App\Models\Governorate;
use App\Models\Newsletter;
use App\Models\PropertyRequest;
use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_a_contact_message(): void
    {
        $payload = [
            'first_name' => 'سارة',
            'last_name' => 'Ahmad',
            'email' => 'sara@example.com',
            'phone' => '0791234567',
            'subject' => 'استفسار عن أرض',
            'message' => 'أرغب بمعرفة تفاصيل القطعة.',
        ];

        $this->postJson('/api/contacts', $payload)
            ->assertCreated()
            ->assertJsonPath('message', 'تم استلام رسالتك.');

        $this->assertDatabaseHas('contacts', ['email' => 'sara@example.com', 'subject' => 'استفسار عن أرض']);
    }

    public function test_contact_requires_the_core_fields(): void
    {
        $this->postJson('/api/contacts', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name', 'last_name', 'email', 'subject', 'message']);
    }

    public function test_contact_rejects_an_invalid_email(): void
    {
        $this->postJson('/api/contacts', [
            'first_name' => 'سارة',
            'last_name' => 'Ahmad',
            'email' => 'not-an-email',
            'subject' => 'Hi',
            'message' => 'Hello',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_it_subscribes_to_the_newsletter(): void
    {
        $this->postJson('/api/newsletter', ['email' => 'reader@example.com'])->assertCreated();

        $this->assertDatabaseHas('newsletters', ['email' => 'reader@example.com']);
    }

    public function test_subscribing_twice_does_not_duplicate_or_error(): void
    {
        $this->postJson('/api/newsletter', ['email' => 'reader@example.com'])->assertCreated();
        $this->postJson('/api/newsletter', ['email' => 'reader@example.com'])->assertCreated();

        $this->assertSame(1, Newsletter::query()->where('email', 'reader@example.com')->count());
    }

    public function test_newsletter_requires_a_valid_email(): void
    {
        $this->postJson('/api/newsletter', ['email' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_it_stores_an_entrustment(): void
    {
        $type = PropertyType::factory()->create();
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
            'village' => 'الجيزة',
            'village_code' => 1234,
            'basin' => 'الحوض الأول',
            'basin_number' => 7,
        ]);

        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'property_type_id' => $type->id,
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1234,
            'basin_number' => 7,
            'plot_number' => '15/55',
            'size' => 600,
            'description' => 'أرغب بعرض الأرض للبيع.',
        ])->assertCreated();

        // The place names are resolved from dls_locations, not trusted from
        // the request — the codes are all the client sends.
        $this->assertDatabaseHas('entrustments', [
            'email' => 'moh@example.com',
            'service_type' => 'sell',
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village' => 'الجيزة',
            'village_code' => 1234,
            'basin' => 'الحوض الأول',
            'basin_number' => 7,
            'plot_number' => '15/55',
        ]);
    }

    public function test_entrustment_requires_a_governorate(): void
    {
        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'description' => 'وصف',
        ])->assertUnprocessable()->assertJsonValidationErrors(['governorate_id']);
    }

    public function test_entrustment_requires_a_district(): void
    {
        $governorate = Governorate::factory()->create();

        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'governorate_id' => $governorate->id,
            'description' => 'وصف',
        ])->assertUnprocessable()->assertJsonValidationErrors(['dls_district']);
    }

    public function test_entrustment_rejects_a_district_from_another_governorate(): void
    {
        $governorate = Governorate::factory()->create();
        $other = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $other->id,
            'district' => 'اراضي اربد',
        ]);

        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي اربد',
            'description' => 'وصف',
        ])->assertUnprocessable()->assertJsonValidationErrors(['dls_district']);
    }

    public function test_entrustment_forces_sale_even_when_rent_is_posted(): void
    {
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
        ]);

        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'service_type' => 'rent',
            'description' => 'وصف',
        ])->assertCreated();

        $this->assertDatabaseHas('entrustments', [
            'email' => 'moh@example.com',
            'service_type' => 'sell',
        ]);
    }

    public function test_entrustment_rejects_an_unknown_property_type(): void
    {
        $governorate = Governorate::factory()->create();

        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'property_type_id' => 999999,
            'governorate_id' => $governorate->id,
            'description' => 'وصف',
            'service_type' => 'sell',
        ])->assertUnprocessable()->assertJsonValidationErrors(['property_type_id']);
    }

    public function test_it_stores_a_property_request(): void
    {
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي الزرقاء',
            'village' => 'الرصيفة',
            'village_code' => 4321,
            'basin' => 'حوض الرصيفة',
            'basin_number' => 3,
        ]);

        $this->postJson('/api/property-requests', [
            'first_name' => 'ليلى',
            'last_name' => 'Ahmad',
            'email' => 'laila@example.com',
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي الزرقاء',
            'village_code' => 4321,
            'basin_number' => 3,
            'min_price' => 100000,
            'max_price' => 300000,
            'min_size' => 400,
            'max_size' => 900,
            'message' => 'أبحث عن أرض سكنية.',
        ])->assertCreated();

        $this->assertDatabaseHas('property_requests', [
            'email' => 'laila@example.com',
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي الزرقاء',
            'village' => 'الرصيفة',
            'village_code' => 4321,
            'basin_number' => 3,
        ]);
    }

    public function test_entrustment_ignores_a_client_supplied_place_name(): void
    {
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create([
            'governorate_id' => $governorate->id,
            'district' => 'اراضي عمان',
            'village' => 'الجيزة',
            'village_code' => 1234,
        ]);

        // `village` is not in the rules, so validated() drops it and the stored
        // name comes from the registry, not the client.
        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'governorate_id' => $governorate->id,
            'dls_district' => 'اراضي عمان',
            'village_code' => 1234,
            'village' => 'قرية مزيفة',
            'description' => 'وصف',
        ])->assertCreated();

        $this->assertDatabaseHas('entrustments', [
            'email' => 'moh@example.com',
            'village' => 'الجيزة',
        ]);
        $this->assertDatabaseMissing('entrustments', ['village' => 'قرية مزيفة']);
    }

    public function test_entrustment_rejects_a_non_integer_property_type(): void
    {
        $governorate = Governorate::factory()->create();
        DlsLocation::factory()->create(['governorate_id' => $governorate->id, 'district' => 'اراضي عمان']);

        $this->postJson('/api/entrustments', [
            'first_name' => 'محمد',
            'last_name' => 'Ahmad',
            'email' => 'moh@example.com',
            'governorate_id' => $governorate->id,
            'property_type_id' => [1],
            'dls_district' => 'اراضي عمان',
            'description' => 'وصف',
        ])->assertUnprocessable()->assertJsonValidationErrors(['property_type_id']);
    }

    public function test_lead_endpoints_are_rate_limited(): void
    {
        // The limiter allows 10 per hour per IP; the 11th attempt is rejected.
        foreach (range(1, 10) as $ignored) {
            $this->postJson('/api/newsletter', ['email' => 'reader'.fake()->unique()->numberBetween(1, 999999).'@example.com'])
                ->assertCreated();
        }

        $this->postJson('/api/newsletter', ['email' => 'blocked@example.com'])
            ->assertStatus(429);
    }

    public function test_lead_models_start_empty(): void
    {
        $this->assertSame(0, Contact::count());
        $this->assertSame(0, Entrustment::count());
        $this->assertSame(0, PropertyRequest::count());
    }
}
