# Lead-table DLS rework — migration + data-model impact map

**Scope:** `entrustments` and `property_requests` — drop `bedrooms`/`bathrooms`,
adopt the DLS cadastral location cascade already used by `properties`.
**Mode:** read-only. No files edited. Every claim cites `file:line` or a command.
**Date:** 2026-10-13 · **Agent:** data-engineer

> Out of scope but referenced: `properties` **keeps** `bedrooms`/`bathrooms`
> (`2026_10_01_000400_create_properties_table.php:19-20`). The admin form already
> dropped those fields (`PropertyForm.php` has no house attributes at all), so
> only the DB columns + API + cards remain, and they stay.

---

## Summary — findings, worst first

| # | Severity | Finding | Location |
|---|----------|---------|----------|
| 1 | **Critical (destructive)** | `DROP COLUMN bedrooms/bathrooms` is irreversible at the data layer. `down()` re-adds empty columns; values are gone. Row count is unknowable from source — must be counted/archived before running. | this doc §4 |
| 2 | **High** | The two lead tables have **no** DLS cadastral columns. `directorate_id` is a *site* directorate, not the DLS cadastral district — the cascade cannot be stored without new columns. | `2026_10_01_000700...:11-27`, `...000800...:11-29` |
| 3 | **High** | Dropping the columns while the app still writes them causes an immediate SQL error (mass-assignment fills a missing column). Ordering: additive migration + code switch **first**, drop **last**. | `Entrustment.php:15-16`, `PropertyRequest.php:18` |
| 4 | **Medium** | No `dls/neighborhoods` endpoint, so the cascade (gov → district → village → basin → **neighborhood** → plot) is incomplete for the lead forms. | `routes/api.php:22-24`, `LocationController.php:69-183` |
| 5 | **Medium** | Neither Filament admin table shows any cadastral field; staff will not see the new lead location data until the tables are extended. | `EntrustmentsTable.php:16-34`, `PropertyRequestsTable.php:16-34` |
| 6 | **Low** | `lang/{en,ar}/validation.php` `bedrooms`/`bathrooms` attribute keys become orphaned once no request validates them. | `lang/en/validation.php:215-216`, `lang/ar/validation.php:44-45` |
| 7 | **Low (pre-existing)** | `2026_10_08_134844` `down()` tries `location NOT NULL` which fails if any row has a NULL `location`. | `2026_10_08_134844...:31` |
| 8 | **Flag** | Cannot mechanically backfill DLS columns for existing lead rows (free-text `location` / site `directorate_id` do not map to a DLS district). Historical rows stay null. | §4.4 |

---

## 1. Every `bedrooms` / `bathrooms` reference

Command: `grep -rn -i 'bedrooms|bathrooms'` over `backend/` + `frontend/src/`
(74 raw matches; the ~15 in `audits/*.md` are prior reports, excluded below).

### REMOVE — on `entrustments` / `property_requests`

**Backend — schema / model / validation / factory**
- `backend/database/migrations/2026_10_01_000700_create_entrustments_table.php:20-21`
- `backend/database/migrations/2026_10_01_000800_create_property_requests_table.php:23-24`
- `backend/app/Models/Entrustment.php:15-16` (`$fillable`)
- `backend/app/Models/PropertyRequest.php:18` (`$fillable`)
- `backend/app/Http/Requests/StoreEntrustmentRequest.php:26-27` (rules)
- `backend/app/Http/Requests/StorePropertyRequestRequest.php:31-32` (rules)
- `backend/database/factories/EntrustmentFactory.php:29-30`
- `backend/database/factories/PropertyRequestFactory.php:35-36`

**Frontend**
- `frontend/src/pages/Entrust.tsx:23-24` (state init), `:44-45` (submit mapping),
  `:189`, `:194-195`, `:199`, `:204-205` (fields + labels)
- `frontend/src/pages/PropertyRequest.tsx:26-27` (state), `:49-50` (submit),
  `:219`, `:224-225`, `:229`, `:234-235` (fields + labels)

**Shared language files (become orphaned, see Finding 6)**
- `backend/lang/en/validation.php:215-216`
- `backend/lang/ar/validation.php:44-45`

### KEEP — on `properties` (out of scope)

- `backend/database/migrations/2026_10_01_000400_create_properties_table.php:19-20` (columns)
- `backend/app/Models/Property.php:20` (`$fillable`)
- `backend/app/Http/Resources/PropertyResource.php:28-29` (API output)
- `backend/database/factories/PropertyFactory.php:28-29`
- `backend/database/seeders/PropertySeeder.php:121-122`
- `backend/database/seeders/PaginationTestSeeder.php:46-47`
- `frontend/src/lib/api.ts:38-39` (`Property` interface)
- `frontend/src/components/PropertyCard.tsx:66`, `:68`, `:70`, `:73`, `:75`, `:77` (render)
- `frontend/src/lib/i18n.tsx:69-70` (ar), `:261-262` (en) — still used by `PropertyCard`

### Checked, found nothing

- **Filament** — `EntrustmentsTable.php` (`:13-41`), `PropertyRequestsTable.php`
  (`:13-41`), `PropertyForm.php` (all 513 lines), `PropertiesTable.php` (`:24-115`):
  no `bedrooms`/`bathrooms` anywhere. Already removed from the admin form
  (confirmed by `audits/2026-10-10-project-status-report.md:41`).
- **Tests** — `grep -rn 'bedrooms|bathrooms' backend/tests` → **0 matches**. No test
  asserts on these fields, so the drop cannot break an existing test; only the
  factories (above) will.
- **`PropertyController`** — not in the rules list (`:42-57`); the fields are
  neither filterable nor writable via the public API.

---

## 2. Current schemas

### `entrustments` (`2026_10_01_000700` + `2026_10_08_134844`)
| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint PK auto | no | `000700:12` |
| `first_name` | varchar(100) | no | `000700:13` |
| `last_name` | varchar(100) | no | `000700:14` |
| `email` | varchar(255) | no | `000700:15` |
| `phone` | varchar(40) | yes | `000700:16` |
| `property_type_id` | bigint FK | yes | → `property_types`, `nullOnDelete`; `000700:17` |
| `location` | varchar(255) | **yes** | originally NOT NULL (`:18`), relaxed by `134844:17` |
| `size` | unsignedInteger | yes | `000700:19` |
| `bedrooms` | unsignedTinyInteger | yes | `000700:20` — **to drop** |
| `bathrooms` | unsignedTinyInteger | yes | `000700:21` — **to drop** |
| `description` | text | no | `000700:22` |
| `service_type` | enum('rent','sell') | no | `000700:23` |
| `created_at`,`updated_at` | timestamp | yes | `000700:24` |
| `governorate_id` | bigint FK | yes | → `governorates`, `nullOnDelete`; `134844:18` |
| `directorate_id` | bigint FK | yes | → `directorates`, `nullOnDelete`; `134844:19` |

Indexes: `index(created_at)` (`000700:26`); implicit indexes from
`constrained()` on `property_type_id`, `governorate_id`, `directorate_id`.

### `property_requests` (`2026_10_01_000800` + `2026_10_08_134845`)
| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint PK auto | no | `000800:12` |
| `first_name` | varchar(100) | no | `000800:13` |
| `last_name` | varchar(100) | no | `000800:14` |
| `email` | varchar(255) | no | `000800:15` |
| `phone` | varchar(40) | yes | `000800:16` |
| `property_type_id` | bigint FK | yes | → `property_types`, `nullOnDelete`; `000800:17` |
| `location` | varchar(255) | yes | already nullable (`000800:18`) |
| `min_price`,`max_price` | decimal(12,2) | yes | `000800:19-20` |
| `min_size`,`max_size` | unsignedInteger | yes | `000800:21-22` |
| `bedrooms` | unsignedTinyInteger | yes | `000800:23` — **to drop** |
| `bathrooms` | unsignedTinyInteger | yes | `000800:24` — **to drop** |
| `message` | text | yes | `000800:25` |
| `created_at`,`updated_at` | timestamp | yes | `000800:26` |
| `governorate_id` | bigint FK | yes | → `governorates`, `nullOnDelete`; `134845:17` |
| `directorate_id` | bigint FK | yes | → `directorates`, `nullOnDelete`; `134845:18` |

Indexes: `index(created_at)` (`000800:28`); implicit FK indexes as above.

**Reversibility of existing migrations:** the two create migrations drop the
table in `down()` (`000700:30-33`, `000800:32-35`) — reversible in structure,
data-destroying. The two structured-location migrations restore the columns in
`down()` (`134844:26-33`, `134845:25-31`) — reversible, except `134844:31`
(`location NOT NULL`) fails if any row has NULL `location` (pre-existing hazard).

**Note on `location`:** both tables still carry the free-text `location` column.
Neither `StoreEntrustmentRequest` nor `StorePropertyRequestRequest` has a
`location` rule (`StoreEntrustmentRequest.php:17-30`,
`StorePropertyRequestRequest.php:17-34`), so it is no longer written by the API.
It is dead for new rows (except factories: `EntrustmentFactory.php:27`,
`PropertyRequestFactory.php:30`). DLS replaces it — keep it nullable for
historical rows, do not reuse it.

---

## 3. What the DLS cascade needs

Exact columns `properties` stores (the cascade target):

| Column | Type | Source |
|---|---|---|
| `village` | varchar(150) null | `2026_10_01_000400...:30` |
| `basin` | varchar(150) null | `2026_10_01_000400...:31` |
| `neighborhood` | varchar(150) null | `2026_10_01_000400...:32` |
| `plot_number` | varchar(100) null | `2026_10_01_000400...:33` |
| `dls_district` | varchar(100) null | `2026_10_08_000200...:18` |
| `village_code` | unsignedInteger null | `2026_10_08_000200...:19` |
| `basin_number` | unsignedInteger null | `2026_10_08_000200...:20` |
| `neighborhood_number` | unsignedInteger null | `2026_10_08_000200...:21` |
| `dls_district_en` | varchar(100) null | `2026_10_10_112059...:21` |
| `village_en` | varchar(150) null | `2026_10_10_112059...:22` |
| `basin_en` | varchar(150) null | `2026_10_10_112059...:23` |
| `neighborhood_en` | varchar(150) null | `2026_10_10_112059...:24` |
| `governorate_id` | bigint FK null | `2026_10_01_000400...:28` |

`governorate_id` is the **site** governorate, resolved from the raw DLS label
through `config/dls.php:20-33` (`PropertyForm::resolveDls` writes it at
`PropertyForm.php:447`). `latitude`/`longitude` decimal(10,7)
(`2026_10_10_171907...:15-16`) are property-map only — **not needed for leads**.

### Recommendation for the two lead tables
Add the same set minus coordinates:
`dls_district`, `village`, `village_code`, `basin`, `basin_number`,
`neighborhood`, `neighborhood_number`, `plot_number` — all nullable.

**`governorate_id` → KEEP.** It is the site governorate the DLS cascade resolves
to (`PropertyForm.php:447`) and it is the only location column the API/library
already filters on (`LocationController.php:72`, `:111`, `:151`). Entrustment
already requires it (`StoreEntrustmentRequest.php:23`).

**`directorate_id` → keep the column, stop writing it, drop later.** The DLS
cadastral district is *not* the site directorate: `PropertyForm::resolveDls`
explicitly sets `directorate_id = null` (`PropertyForm.php:456`). Writing both
would create two contradictory location truths. Recommended path: null it on new
rows now (and delete the directorate-mismatch validation in
`StoreEntrustmentRequest.php:47-67` / `StorePropertyRequestRequest.php:55-75`),
keep the column for existing rows, and drop it in a **later** cleanup migration
once nothing reads it. Do not drop it in the same migration that adds DLS — add
before remove.

**`_en` columns → skip initially.** `properties` needs them only because the
public SQL search scope matches English terms (`Property.php:155-165`), and they
are populated by the `saving` hook (`Property.php:62-67`). Leads have no public
search and no such hook; adding `_en` columns without porting that hook produces
dead columns. Add them only if the admin tables must render English cadastral
names, and if so, port the `DlsName` sync too.

**Indexes:** currently there is **no query that filters or sorts leads by
location** — the only list access is admin, sorted `created_at desc`
(`EntrustmentsTable.php:40`, `PropertyRequestsTable.php:40`). Per
"index from real queries", add **no** new indexes for the DLS columns in this
change. Revisit only if a lead-side geographic filter is built.

---

## 4. Migration plan

Recommendation: **three migrations**, additive first, destructive last, each
reversible in structure. Separate the destructive cleanup from the feature so the
feature can ship and be verified before any data is dropped.

### 4.1 `2026_10_13_XXXXXX_add_dls_location_to_entrustments_table.php`
```php
public function up(): void {
    Schema::table('entrustments', function (Blueprint $table) {
        $table->string('dls_district', 100)->nullable();
        $table->string('village', 150)->nullable();
        $table->unsignedInteger('village_code')->nullable();
        $table->string('basin', 150)->nullable();
        $table->unsignedInteger('basin_number')->nullable();
        $table->string('neighborhood', 150)->nullable();
        $table->unsignedInteger('neighborhood_number')->nullable();
        $table->string('plot_number', 100)->nullable();
    });
}
public function down(): void {
    Schema::table('entrustments', function (Blueprint $table) {
        $table->dropColumn(['dls_district','village','village_code','basin',
            'basin_number','neighborhood','neighborhood_number','plot_number']);
    });
}
```
Fully reversible (no data written yet). No index.

### 4.2 `2026_10_13_XXXXXX_add_dls_location_to_property_requests_table.php`
Identical columns on `property_requests`; identical `down()`.

### 4.3 `2026_10_13_XXXXXX_drop_house_attributes_from_lead_tables.php`
> **Destructive. Run only after 4.1/4.2 are deployed and the code switch (§5) is
> live and verified.**

```php
public function up(): void {
    Schema::table('entrustments', fn (Blueprint $t) => $t->dropColumn(['bedrooms','bathrooms']));
    Schema::table('property_requests', fn (Blueprint $t) => $t->dropColumn(['bedrooms','bathrooms']));
}
public function down(): void {
    // Structure only. The data is NOT recoverable.
    Schema::table('entrustments', function (Blueprint $t) {
        $t->unsignedTinyInteger('bedrooms')->nullable();
        $t->unsignedTinyInteger('bathrooms')->nullable();
    });
    Schema::table('property_requests', function (Blueprint $t) {
        $t->unsignedTinyInteger('bedrooms')->nullable();
        $t->unsignedTinyInteger('bathrooms')->nullable();
    });
}
```

**Plainly stated risk — data loss.** `DROP COLUMN` is MySQL DDL: it commits
implicitly and cannot be rolled back; `down()` restores the *columns*, never the
*values*. Every `bedrooms`/`bathrooms` value on a live lead row is destroyed
permanently.

**Row count is not determinable from the code.** The factories create values
(`EntrustmentFactory.php:29-30`, `PropertyRequestFactory.php:35-36`) but production
row counts live only in the DB. Before running 4.3 the implementing agent must,
against the real database:

```sql
SELECT COUNT(*) AS rows_with_house_data
FROM entrustments
WHERE bedrooms IS NOT NULL OR bathrooms IS NOT NULL;
SELECT COUNT(*) AS rows_with_house_data
FROM property_requests
WHERE bedrooms IS NOT NULL OR bathrooms IS NOT NULL;
-- and archive:
-- CREATE TABLE entrustments_house_attrs_backup AS SELECT id,bedrooms,bathrooms FROM entrustments;
-- CREATE TABLE property_requests_house_attrs_backup AS SELECT id,bedrooms,bathrooms FROM property_requests;
```

If either count is non-zero and unrecoverable otherwise, export before dropping.
If the counts are zero, the drop is safe and the backup is unnecessary.

### 4.4 Backfill — not mechanically possible
Existing lead rows store free-text `location` and a site `directorate_id`; neither
maps to a DLS cadastral district/village/basin. There is **no idempotent backfill**
available from the current data. Pre-existing rows will have NULL DLS columns —
acceptable for historical leads; state it, do not fake a mapping.

### 4.5 Ordering summary
1. Ship 4.1 + 4.2 (additive, reversible).
2. Ship the code switch (§5) — models/requests/factories/frontend use DLS.
3. Confirm no reads/writes of `bedrooms`/`bathrooms` remain on the lead path
   (`grep` after §5).
4. Count + archive (4.3 query).
5. Run 4.3 (destructive).
6. Later, a separate cleanup migration drops `directorate_id` and `location` if
   and only if nothing reads them.

---

## 5. Follow-up edit checklist (do not edit now)

**Models**
- `backend/app/Models/Entrustment.php:15-16` — drop `bedrooms`/`bathrooms` from
  `$fillable`; add DLS columns (`dls_district`, `village`, `village_code`,
  `basin`, `basin_number`, `neighborhood`, `neighborhood_number`, `plot_number`).
- `backend/app/Models/PropertyRequest.php:18` — same.

**FormRequests**
- `backend/app/Http/Requests/StoreEntrustmentRequest.php:26-27` — remove rules;
  add DLS rules (mirror `PropertyController.php:46-48` for shape). Remove the
  directorate-mismatch block `:38-67` if `directorate_id` is retired.
- `backend/app/Http/Requests/StorePropertyRequestRequest.php:31-32` — same;
  block at `:44-53`, `:55-75`.

**Factories**
- `backend/database/factories/EntrustmentFactory.php:29-30` — remove; replace
  `location` (`:27`) and add DLS fields.
- `backend/database/factories/PropertyRequestFactory.php:35-36` — same
  (`location` at `:30`).

**Language (only after confirming no request validates the attribute)**
- `backend/lang/en/validation.php:215-216`, `backend/lang/ar/validation.php:44-45`.

**Frontend**
- `frontend/src/pages/Entrust.tsx:23-24`, `:44-45`, `:189-207` — remove house
  fields; add the DLS cascade (reuse `useGovernorates`, plus new DLS hooks).
- `frontend/src/pages/PropertyRequest.tsx:26-27`, `:49-50`, `:219-238` — same.
- `frontend/src/lib/api.ts:225-251` — add `dlsNeighborhoods(governorateId, district, villageCode, basinNumber, available)`; add the response type near `DlsBasin` (`:106-110`). No `neighborhood_number` is returned by any endpoint today.
- `frontend/src/lib/queries.ts:60-94` — add `useDlsNeighborhoods` (pattern of
  `useDlsBasins`).

**Backend endpoint (missing)**
- `backend/routes/api.php:22-24` — add `Route::get('dls/neighborhoods', ...)`.
- `backend/app/Http/Controllers/Api/LocationController.php` — add
  `dlsNeighborhoods()` after `dlsBasins` (`:148-183`); the `DlsLocation` table
  already holds `neighborhood`/`neighborhood_number` (`2026_10_08_000100...:25-26`).

**Filament (optional but recommended)**
- `backend/app/Filament/Resources/Entrustments/Tables/EntrustmentsTable.php:16-34`
  — replace `directorate.name_ar` (`:24`) with the cadastral fields if staff must
  read them (`Entrustment` has no form/schema — resource is table-only).
- `backend/app/Filament/Resources/PropertyRequests/Tables/PropertyRequestsTable.php:24`
  — same.

**Tests**
- No existing test references `bedrooms`/`bathrooms` (`grep` = 0). The entrustment
  store test (`tests/Feature/LeadApiTest.php:77-101`) and request store test
  (`:160-183`) do **not** send house attributes, so they keep passing after the
  drop. Add coverage for: DLS columns persist on both leads, the new
  `dls/neighborhoods` endpoint, and that posting `bedrooms` is either ignored or
  rejected. `tests/Feature/LocationApiTest.php:188-193` is the template for the
  endpoint test.

---

## 6. Could not determine from the code
- Live row counts / whether any production lead has non-null
  `bedrooms`/`bathrooms` (no DB access in this read-only pass) — blocks the
  data-loss risk assessment; see §4.3.
- Whether product intends `governorate_id` to become required on
  `property_requests` (currently nullable, `StorePropertyRequestRequest.php:23`)
  while `entrustments` requires it (`StoreEntrustmentRequest.php:23`).
- Whether the admin UI must display English cadastral names for leads (drives the
  `_en` decision in §3).
