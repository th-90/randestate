<?php

namespace Tests\Unit;

use App\Support\DlsCoordinates;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Guards the shared DLS coordinate logic used by coordinates:fetch-dls and
 * the admin form's "Fetch from DLS" action: where-clause padding, plot-number
 * parsing, the shoelace centroid, and the JTM → Cassini service fallback.
 */
class DlsCoordinatesTest extends TestCase
{
    public function test_where_clause_zero_pads_codes_and_defaults_the_sector(): void
    {
        $this->assertSame(
            "VILL_CODE='0131' AND HOD_CODE='007' AND SECTOR_CODE='000' AND PARCEL_ID='00015'",
            DlsCoordinates::whereClause(131, 7, null, '15/55'),
        );
    }

    public function test_where_clause_uses_the_neighborhood_number_when_present(): void
    {
        $this->assertSame(
            "VILL_CODE='0655' AND HOD_CODE='007' AND SECTOR_CODE='003' AND PARCEL_ID='00154'",
            DlsCoordinates::whereClause(655, 7, 3, '154'),
        );
    }

    public function test_where_clause_rejects_an_unparseable_plot_number(): void
    {
        $this->assertNull(DlsCoordinates::whereClause(131, 7, null, 'قطعة 15'));
    }

    public function test_parcel_id_accepts_deed_notation_and_plain_numbers(): void
    {
        $this->assertSame('00015', DlsCoordinates::parcelId('15/55'));
        $this->assertSame('00015', DlsCoordinates::parcelId(' 15 / 55 '));
        $this->assertSame('00154', DlsCoordinates::parcelId('154'));
        $this->assertNull(DlsCoordinates::parcelId('abc'));
        $this->assertNull(DlsCoordinates::parcelId(''));
    }

    public function test_centroid_of_a_square_ring_is_its_center(): void
    {
        $ring = [[35.8, 32.0], [35.8, 32.1], [35.9, 32.1], [35.9, 32.0]];

        [$lon, $lat] = DlsCoordinates::centroid($ring);

        // Shoelace accumulates float error; the command rounds to 7 decimals
        // before storing, so assert within a tight delta.
        $this->assertEqualsWithDelta(35.85, $lon, 1e-9);
        $this->assertEqualsWithDelta(32.05, $lat, 1e-9);
    }

    public function test_centroid_of_a_degenerate_ring_falls_back_to_the_vertex_average(): void
    {
        $ring = [[35.8, 32.0], [35.8, 32.0], [35.8, 32.0]];

        $this->assertSame([35.8, 32.0], DlsCoordinates::centroid($ring));
    }

    public function test_query_centroid_hits_the_jtm_service(): void
    {
        Http::fake([
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/*' => Http::response([
                'features' => [
                    ['geometry' => ['rings' => [[[35.8, 32.0], [35.8, 32.1], [35.9, 32.1], [35.9, 32.0]]]]],
                ],
            ]),
        ]);

        [$lon, $lat] = DlsCoordinates::queryCentroid('VILL_CODE=...');

        $this->assertEqualsWithDelta(35.85, $lon, 1e-9);
        $this->assertEqualsWithDelta(32.05, $lat, 1e-9);
    }

    public function test_query_centroid_falls_back_to_the_cassini_service(): void
    {
        Http::fake([
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/*' => Http::response(['features' => []]),
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_Cassini_Service_STG/*' => Http::response([
                'features' => [
                    ['geometry' => ['rings' => [[[35.7, 31.1], [35.7, 31.2], [35.8, 31.2], [35.8, 31.1]]]]],
                ],
            ]),
        ]);

        [$lon, $lat] = DlsCoordinates::queryCentroid('VILL_CODE=...');

        $this->assertEqualsWithDelta(35.75, $lon, 1e-9);
        $this->assertEqualsWithDelta(31.15, $lat, 1e-9);
    }

    public function test_query_centroid_returns_null_when_no_service_matches(): void
    {
        Http::fake([
            'https://maps.dls.gov.jo/arcgis/rest/services/*' => Http::response(['features' => []]),
        ]);

        $this->assertNull(DlsCoordinates::queryCentroid('VILL_CODE=...'));
    }

    public function test_is_configured_reflects_the_credentials(): void
    {
        config(['dls.coordinates.username' => null, 'dls.coordinates.password' => null]);
        $this->assertFalse(DlsCoordinates::isConfigured());

        config(['dls.coordinates.username' => 'user', 'dls.coordinates.password' => 'pass']);
        $this->assertTrue(DlsCoordinates::isConfigured());
    }

    public function test_query_centroid_attaches_a_token_when_configured(): void
    {
        config(['dls.coordinates.username' => 'user', 'dls.coordinates.password' => 'pass']);

        Http::fake([
            'https://maps.dls.gov.jo/arcgis/tokens/*' => Http::response([
                'token' => 'tok-123',
                'expires' => (time() + 3600) * 1000,
            ]),
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/*' => Http::response([
                'features' => [
                    ['geometry' => ['rings' => [[[35.8, 32.0], [35.8, 32.1], [35.9, 32.1], [35.9, 32.0]]]]],
                ],
            ]),
        ]);

        DlsCoordinates::queryCentroid('VILL_CODE=...');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'DLS_JTM_Service_STG')
            && str_contains($request->url(), 'token=tok-123'));
    }

    public function test_query_centroid_reuses_the_cached_token(): void
    {
        config(['dls.coordinates.username' => 'user', 'dls.coordinates.password' => 'pass']);

        Http::fake([
            'https://maps.dls.gov.jo/arcgis/tokens/*' => Http::response([
                'token' => 'tok-123',
                'expires' => (time() + 3600) * 1000,
            ]),
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/*' => Http::response([
                'features' => [
                    ['geometry' => ['rings' => [[[35.8, 32.0], [35.8, 32.1], [35.9, 32.1], [35.9, 32.0]]]]],
                ],
            ]),
        ]);

        DlsCoordinates::queryCentroid('VILL_CODE=...');
        DlsCoordinates::queryCentroid('VILL_CODE=...');

        // The token is minted once and reused for the second query.
        Http::assertSent(fn ($request) => str_contains($request->url(), 'generateToken'), 1);
    }

    public function test_query_centroid_falls_back_to_anonymous_when_the_token_request_fails(): void
    {
        config(['dls.coordinates.username' => 'user', 'dls.coordinates.password' => 'pass']);

        Http::fake([
            'https://maps.dls.gov.jo/arcgis/tokens/*' => Http::response(
                ['error' => ['code' => 401, 'message' => 'Invalid credentials']],
                401,
            ),
            'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/*' => Http::response([
                'features' => [
                    ['geometry' => ['rings' => [[[35.8, 32.0], [35.8, 32.1], [35.9, 32.1], [35.9, 32.0]]]]],
                ],
            ]),
        ]);

        [$lon, $lat] = DlsCoordinates::queryCentroid('VILL_CODE=...');

        $this->assertEqualsWithDelta(35.85, $lon, 1e-9);
        $this->assertEqualsWithDelta(32.05, $lat, 1e-9);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'DLS_JTM_Service_STG')
            && ! str_contains($request->url(), 'token='));
    }
}
