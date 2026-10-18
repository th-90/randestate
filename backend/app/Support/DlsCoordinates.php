<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Exact plot coordinates from the DLS ArcGIS services
 * (maps.dls.gov.jo/arcgis/rest/services/*_STG) — the same cadastral data the
 * DLS interactive map shows.
 *
 * DLS now secures these services: anonymous queries come back "Token Required".
 * When DLS_USERNAME/DLS_PASSWORD are configured we exchange them for a
 * short-lived token (generateToken) and attach it to every query; without them
 * the request still goes out anonymously (in case DLS reopens access), so the
 * caller must tell the two "no result" cases apart — see isConfigured().
 *
 * Matching key: village_code + basin_number + neighborhood_number + plot_number
 * (zero-padded to the DLS widths: 4/3/3/5). plot_number accepts a plain number
 * ("154") or the deed notation ("15/55" → parcel 15).
 *
 * Shared by the coordinates:fetch-dls command and the admin form's
 * "Fetch from DLS" action.
 *
 * ponytail: this is an undocumented endpoint; it may change or be locked down
 * again at any time. Use it as a one-time import, never as a runtime
 * dependency. Ceiling: if it breaks again, fall back to coordinates:import.
 */
class DlsCoordinates
{
    private const TOKEN_CACHE_KEY = 'dls.arcgis_token';

    /** JTM first, Cassini as fallback — both STG, both token-gated. */
    private const SERVICES = [
        'https://maps.dls.gov.jo/arcgis/rest/services/DLS_JTM_Service_STG/MapServer/2',
        'https://maps.dls.gov.jo/arcgis/rest/services/DLS_Cassini_Service_STG/MapServer/3',
    ];

    /**
     * Zero-padded DLS where clause, or null when the plot number is unusable.
     */
    public static function whereClause(
        int $villageCode,
        int $basinNumber,
        ?int $neighborhoodNumber,
        string $plotNumber,
    ): ?string {
        $parcel = self::parcelId($plotNumber);
        if ($parcel === null) {
            return null;
        }

        $village = str_pad((string) $villageCode, 4, '0', STR_PAD_LEFT);
        $basin = str_pad((string) $basinNumber, 3, '0', STR_PAD_LEFT);
        $sector = $neighborhoodNumber === null
            ? '000'
            : str_pad((string) $neighborhoodNumber, 3, '0', STR_PAD_LEFT);

        return "VILL_CODE='{$village}' AND HOD_CODE='{$basin}' AND SECTOR_CODE='{$sector}' AND PARCEL_ID='{$parcel}'";
    }

    /**
     * "15/55" → parcel 15 (the first number is the parcel, the second the
     * part); "154" → parcel 154. Anything else → null.
     */
    public static function parcelId(string $plotNumber): ?string
    {
        $plotNumber = trim($plotNumber);

        if (preg_match('/^(\d+)\s*\/\s*\d+$/', $plotNumber, $m)) {
            return str_pad($m[1], 5, '0', STR_PAD_LEFT);
        }

        if (ctype_digit($plotNumber)) {
            return str_pad($plotNumber, 5, '0', STR_PAD_LEFT);
        }

        return null;
    }

    /**
     * Whether DLS credentials are configured. When false, queries are sent
     * anonymously and DLS rejects them — callers should report that plainly
     * rather than as "no parcel matched".
     */
    public static function isConfigured(): bool
    {
        return filled(config('dls.coordinates.username'))
            && filled(config('dls.coordinates.password'));
    }

    /**
     * A cached DLS access token, minted from the configured credentials, or
     * null when unconfigured / the request fails (caller then queries
     * anonymously). Cached until just before the server-reported expiry.
     */
    private static function token(): ?string
    {
        if (! self::isConfigured()) {
            return null;
        }

        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = Http::asForm()->timeout(15)->post(config('dls.coordinates.token_url'), [
            'username' => config('dls.coordinates.username'),
            'password' => config('dls.coordinates.password'),
            'f' => 'json',
        ]);

        $token = $response->json('token');
        if (! is_string($token) || $token === '') {
            Log::warning('DLS ArcGIS token request failed.', ['status' => $response->status()]);

            return null;
        }

        // expires is epoch milliseconds; refresh a minute early.
        $expiresMs = (int) $response->json('expires', 0);
        $ttl = $expiresMs > 0
            ? max(1, intdiv($expiresMs, 1000) - time() - 60)
            : 3000; // ponytail: 50 min fallback when the server omits expiry.

        Cache::put(self::TOKEN_CACHE_KEY, $token, $ttl);

        return $token;
    }

    /**
     * @return array{0: float, 1: float}|null lon/lat of the parcel centroid
     */
    public static function queryCentroid(string $where): ?array
    {
        $token = self::token();

        foreach (self::SERVICES as $service) {
            $query = [
                'where' => $where,
                'returnGeometry' => 'true',
                'outSR' => 4326,
                'outFields' => 'VILL_CODE,HOD_CODE,SECTOR_CODE,PARCEL_ID,DLS_KEY',
                'f' => 'json',
            ];

            if ($token !== null) {
                $query['token'] = $token;
            }

            $response = Http::timeout(15)->get($service.'/query', $query);

            if (! $response->ok()) {
                continue;
            }

            $rings = $response->json('features.0.geometry.rings');
            if (is_array($rings) && isset($rings[0]) && is_array($rings[0])) {
                return self::centroid($rings[0]);
            }
        }

        return null;
    }

    /**
     * Shoelace polygon centroid of the outer ring (WGS84 degrees — accurate
     * enough for a map pin at parcel scale).
     *
     * @param  list<array{0: float, 1: float}>  $ring
     * @return array{0: float, 1: float}
     */
    public static function centroid(array $ring): array
    {
        $count = count($ring);
        $area = 0.0;
        $cx = 0.0;
        $cy = 0.0;

        for ($i = 0; $i < $count; $i++) {
            [$x1, $y1] = $ring[$i];
            [$x2, $y2] = $ring[($i + 1) % $count];
            $cross = $x1 * $y2 - $x2 * $y1;
            $area += $cross;
            $cx += ($x1 + $x2) * $cross;
            $cy += ($y1 + $y2) * $cross;
        }

        if (abs($area) < 1e-12) {
            // Degenerate polygon — fall back to the vertex average.
            return [
                array_sum(array_column($ring, 0)) / $count,
                array_sum(array_column($ring, 1)) / $count,
            ];
        }

        // $area holds twice the true polygon area (the ½ is folded into the
        // divisor below), so the centroid divisor is 6·(area/2) = 3·area.
        return [$cx / (3 * $area), $cy / (3 * $area)];
    }
}
