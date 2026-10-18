# DLS Coordinates Integration — Session Report

**Date:** 2026-10-11
**Author:** assistant (this session's verified work)
**Project:** `/home/admin/AGY/randestate` — bilingual (AR/EN) Jordanian real-estate platform

---

## 1. Goal

Give every property an exact plot location (lat/lng) on the map, without the
admin typing coordinates by hand. The DLS interactive map
(`maps.dls.gov.jo/dlsweb/`) is CAPTCHA-gated and its production ArcGIS services
return error 499 "Token Required", so the original plan was a manual export →
CSV import workflow.

## 2. Discovery: the public DLS staging services

The **staging** ArcGIS services on `maps.dls.gov.jo` are openly queryable — no
token, no CAPTCHA — and serve the same cadastral data the public map shows:

| Service | Layer | Content |
|---|---|---|
| `DLS_JTM_Service_STG/MapServer/2` | قطع الاراضي | Parcel polygons (JTM projection) |
| `DLS_Cassini_Service_STG/MapServer/3` | parcels | Parcel polygons (Cassini projection, fallback) |
| `Tables_STG` | lookups | Reference tables |

Verified live with real parcel queries (`outSR=4326` returns WGS84 geometry).
Parcel layer fields map 1:1 to our stored columns: `VILL_CODE` (4-digit) ↔
`village_code`, `HOD_CODE` (3-digit) ↔ `basin_number`, `SECTOR_CODE` (3-digit)
↔ `neighborhood_number` (default `'000'` when null), `PARCEL_ID` (5-digit) ↔
`plot_number`.

**Caveat (ponytail):** undocumented staging endpoint — may change or be locked
down at any time. One-time import tool, never a runtime dependency. Fallback:
`coordinates:import` (CSV).

## 3. What was built

### `App\Support\DlsCoordinates` (new, shared service)
`backend/app/Support/DlsCoordinates.php` — the single source of truth for the
DLS query logic, used by both the command and the admin form action:
- `whereClause()` — zero-padded `VILL_CODE/HOD_CODE/SECTOR_CODE/PARCEL_ID` where clause
- `parcelId()` — `"15/55"` → parcel 15 (deed notation), `"154"` → parcel 154, else null
- `queryCentroid()` — JTM first, Cassini fallback, `outSR=4326`
- `centroid()` — shoelace polygon centroid (divisor `3·area`; degenerate rings
  fall back to vertex average)

### `coordinates:fetch-dls` command (refactored onto the service)
`backend/app/Console/Commands/FetchDlsCoordinates.php` — iterates properties
with a complete DLS reference, fetches exact parcel centroids, updates
lat/lng. Options: `--only-missing`, `--sleep=200`. Reports unmatched/skipped;
safe to re-run.

### Admin form "Fetch from DLS" button (new)
`backend/app/Filament/Resources/Properties/Schemas/PropertyForm.php` — a
`Filament\Schemas\Components\Actions` button in the location section that
reads the live cascade state (village, basin, neighborhood, plot number),
queries the service, and fills the latitude/longitude fields. Notifications
for: incomplete reference, unparseable plot number, no DLS match, success.
Labels + notifications localised (AR/EN) in `lang/{ar,en}/admin.php`.

### `coordinates:import` command (from earlier in the session)
`backend/app/Console/Commands/ImportCoordinates.php` — CSV import
(title, lat, lng) with Arabic-Excel `;`/decimal-comma handling. Ready for the
manual-export fallback path.

## 4. Verification

- **Live run** of `coordinates:fetch-dls` against the real service: 3 of 12
  properties matched real parcels; 9 unmatched (fabricated/absent references).
- **Demo-data correction:** the 2 demo lands whose fabricated plot numbers
  coincidentally matched real parcels (in the *wrong* neighborhood — e.g. the
  "الجبيهة" listing's DLS reference is actually ابو علندا) were reverted to
  their approximate neighborhood centers (32.033/35.873 and 30.196/35.734).
  The `اراضي` entry with a real reference (village 757, plot 50) kept its
  exact parcel location (31.9315225/35.5667810) — proof the feature works.
- **Tests:** `tests/Unit/DlsCoordinatesTest.php` (9 tests: padding, parsing,
  centroid math, service fallback), `tests/Feature/FetchDlsCoordinatesTest.php`
  (6 tests, `Http::fake`), `tests/Feature/DlsImportTest.php` extended with
  button-label render assertions (AR + EN).
- **Suite:** 152/152 passing, 514 assertions. Pint clean.

## 5. Honest limitations

1. **Staging endpoint, undocumented.** If it disappears or changes, the
   integration breaks. Fallback: `coordinates:import` (manual export), or
   re-investigate the endpoint (see AGENTS.md caveat).
2. **Demo data has fabricated plot numbers.** The fetch path is only correct
   for real properties with real DLS references. Demo listings will be
   reported as unmatched (correct behavior).
3. **No browser in this environment** — the button's rendering is verified by
   the smoke test (label present on the create page), not visually.

## 6. Next steps

- Enter real DLS references for real properties, then run
  `php artisan coordinates:fetch-dls` (or use the new admin button per
  property).
- If the user provides a DLS-exported CSV, run `coordinates:import`.