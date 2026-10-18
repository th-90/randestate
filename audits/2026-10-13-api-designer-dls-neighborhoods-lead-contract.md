# API contract — DLS neighborhoods endpoint + land-only lead POSTs

**Date:** 2026-10-13
**Agent:** api-designer
**Scope:** `GET /api/dls/neighborhoods` (new), `POST /api/entrustments`,
`POST /api/property-requests` (rework), error envelope, backwards compatibility,
security surface.
**Mode:** read-only. No files edited. Every claim cites `file:line` or a command
with its output.

---

## Summary — findings, worst first

| # | Sev | Finding | Location |
|---|-----|---------|----------|
| 1 | **High** | The basin-keying comment in `PropertyForm` is wrong at the scope it operates in. Measured from the source file: `basin_number` is **unique within a village** (0 collisions), so the cascade can key on numbers alone; but `neighborhood_number` has **exactly 1 within-basin collision**, so the leaf needs a deterministic tiebreak (or the name). | `PropertyForm.php:340-345` vs probe output (§1) |
| 2 | **High** | The two prior specs conflict on the neighborhoods level: product-analyst says *do not build* it, data-engineer says *build* it. This task resolves the conflict — the endpoint is in scope, and its required params must include `basin_number` (neighborhood numbers are reused across 933 basins within a village). | `2026-10-13-handoff-product-analyst-to-api-designer.md:34-41`; `2026-10-13-data-engineer-lead-tables-dls-rework.md:329-337`; probe (§1) |
| 3 | **Medium** | Request contract: **codes-only + server-derived names** is the safe design. Do **not** add `village`/`basin`/`neighborhood` name fields to the request rules — `create($request->validated())` passes rule keys straight to `$fillable`, so a name rule would let a client control stored text. | `LeadController.php:38,45`; `Entrustment.php:13-17`; `PropertyRequest.php:15-19` |
| 4 | **Medium** | Breaking change, no versioning, no read-back. In-place change is safe **only** for the first-party frontend; stale entrust clients will 422 on the new required DLS fields. Removed fields (`bedrooms`/`bathrooms`/`directorate_id`) should be silently ignored, not `prohibited`. | `routes/api.php:20-43`; §6 |
| 5 | **Medium** | Naming inconsistency: the public endpoint returns `district`, but the properties filter/column and both prior specs use `dls_district`. Pick `dls_district` for the request; document the one-line map. | `LocationController.php:92-95`; `PropertyController.php:46`; `frontend/src/lib/api.ts:82` |
| 6 | **Medium** | New error keys needed (`api.dls_mismatch`, `api.dls_incomplete`) and the validation `attributes` maps are missing `district`, `village_code`, `basin_number` — today a 422 on `/api/dls/villages` renders the raw key. | `lang/en/validation.php:205-226`; `lang/ar/validation.php:34-55` |
| 7 | **Low** | The new endpoint sits under the 120/min `api` limiter, not the 10/hr `leads` limiter, and serves static data — cache it; a full-registry scrape is feasible. | `AppServiceProvider.php:35-41`; `bootstrap/app.php:35` |
| 8 | **Low** | The cascade `exists()` lookup is not covered by the `dls_locations` index `(governorate_id, district, village)`. Fine at 12k rows; add a covering index if lead volume grows. | `2026_10_08_000100_create_dls_locations_table.php:29` |
| 9 | **Low (pre-existing)** | `throttle:leads` is IP-keyed and `TRUSTED_PROXIES` defaults to empty — behind a proxy without config, all clients share one bucket (site-wide lead-form DoS). The rework does not fix it. | `AppServiceProvider.php:39-41`; `bootstrap/app.php:41-46` |

---

## 1. Design basis — measured keying facts (read this before the spec)

The keying decision for the cascade rests on how the DLS registry actually
repeats. The code comments and the data disagree, so I measured the source file
(`tablecodingvillages.xlsx`, the same file `dls:import` consumes —
`ImportDlsLocations.php:25`).

```
$ python3 /tmp/opencode/dls_probe.py
data rows: 12160
same-named villages (>1 code in a district): 26
one village_code with >1 village name: 0
basin_number shared by >1 name (within village): 0
basin name with >1 number (within village): 36
neighborhood_number shared by >1 name (within basin): 1
neighborhood name with >1 number (within basin): 26
number-only neighborhood key (vc,bn,nn) maps to >1 neighborhood name: 1
same neighborhood_number used across >1 basin (within village): 933
distinct governorates in file: 12
```

```
$ python3 /tmp/opencode/dls_probe2.py   (collision detail)
basin_number->name collisions @ (gov,dist,village_code): 0
basin_number->name collisions @ (gov,dist): 978
neighborhood_number->name collisions @ (gov,dist,vc,bn): 1
--- the neighborhood_number collisions (number -> >1 name) ---
key ('محافظة العاصمة', 'اراضي غرب عمان', '61', '0', '0') -> {'جدول الأحياء', 'الخربه'}
--- neighborhood_number reused across basins within a village ---
count: 933
total distinct (gov,dist,vc,bn,bas,nn,nb) tuples: 12160
total rows: 12160
```

```
$ python3 - <<'PY'   (response-size ceiling)
max districts per governorate: (7, 12)
max villages per (gov,district): (183, 33)
max basins per (gov,district,village): (160, 1074)
max neighborhoods per (gov,district,vc,basin_number): (76, 9485)
```

What this proves:

1. **`village_code` is the village key.** 26 same-named villages per district,
   but a code never maps to two names. Matches `DlsImportTest.php:114-136` and
   the `dlsVillages` response carrying `village_code` (`LocationController.php:132-136`).
2. **`basin_number` is the basin key within a village.** 36 basin *names* repeat
   with different numbers, but a number never maps to two names at village scope
   (0 collisions). The `PropertyForm` comment "one number is shared by two names"
   (`PropertyForm.php:342-343`) is **not supported by the data at the scope it
   operates in** — the 978 collisions only appear at district scope (numbers
   reused across villages), which the `village_code` filter already disambiguates.
   The `number|name` admin key (`PropertyForm.php:359-361`) is defensive, not
   required. The `DlsImportTest.php:99-102` assertion that the key "must be
   number|name" tests the admin key format, not a data ambiguity.
3. **`neighborhood_number` is the neighborhood key, with exactly one collision.**
   `('محافظة العاصمة', 'اراضي غرب عمان', village 61, basin 0, number 0)` maps to
   two names (`جدول الأحياء` / `الخربه`). Everywhere else the number is unique
   within a basin. So the request contract needs a deterministic tiebreak (or the
   name) for this single case.
4. **`basin_number` must be a required filter on the neighborhoods endpoint.**
   `neighborhood_number` is reused across 933 basins within a village — an
   endpoint keyed only by `village_code` would merge unrelated basins.
5. **No pagination needed.** Largest response is 183 villages, 160 basins, or 76
   neighborhoods. Matches the sibling convention (no pagination on any DLS
   endpoint, `LocationController.php:69-183`).

---

## 2. The missing endpoint — `GET /api/dls/neighborhoods`

Name and shape: keep `/api/dls/neighborhoods`. It is the natural 4th plural in
the existing `dls/{districts,villages,basins}` family (`routes/api.php:22-24`),
and the `dls_locations` table already holds `neighborhood`/`neighborhood_number`
(`2026_10_08_000100_create_dls_locations_table.php:25-26`). No verb, no
version segment — house convention.

| Aspect | Spec |
|---|---|
| Route | `Route::get('dls/neighborhoods', [LocationController::class, 'dlsNeighborhoods'])` — after `dls/basins` (`routes/api.php:24`) |
| Auth | none — public, same as siblings |
| `governorate_id` | **required** `integer` `exists:governorates,id` — mirrors `dlsDistricts` (`LocationController.php:71-73`) |
| `district` | **required** `string` `max:100` — mirrors `dlsVillages` (`:112`) |
| `village_code` | **required** `integer` — mirrors `dlsBasins` (`:153`) |
| `basin_number` | **required** `integer` — the parent's key; required because neighborhood numbers repeat across basins (933 cases, §1) |
| `basin` (name) | **not required** — `basin_number` is unique within a village (0 collisions, §1). Optional `string max:150` may be added as a defensive narrowing filter, but it is not needed for correctness |
| `available` | optional boolean, same semantics as siblings (`:77,115,156`) |
| Response | `200` `{"data":[{"neighborhood":"…","neighborhood_number":int,"neighborhood_en":"…"}]}` — mirrors `dlsBasins` (`:175-180`) |
| Ordering | `orderBy('neighborhood')` (name) — matches `district`/`village`/`basin` ordering (`:90,130,173`). Note: the admin form orders neighborhoods by number (`PropertyForm.php:390`); the public convention wins |
| Empty result | `200 {"data":[]}` for a valid-but-unmatched combination — sibling convention; these endpoints never 404 on a bad-but-valid filter |
| `available=1` | restrict to `neighborhood_number` present on published properties scoped by `(governorate_id, dls_district, village_code, basin_number)` — mirror `dlsBasins` (`:162-171`). Properties store `neighborhood_number` (`2026_10_08_000200:21`) |
| Errors | `422 {message, errors}` for missing/invalid params (same as siblings, tested at `LocationApiTest.php:188-193`); `429 {message}` under the api limiter |

Controller shape (a near-copy of `dlsBasins`, `LocationController.php:148-183`):

```php
$filters = $request->validate([
    'governorate_id' => ['required', 'integer', 'exists:governorates,id'],
    'district'       => ['required', 'string', 'max:100'],
    'village_code'   => ['required', 'integer'],
    'basin_number'   => ['required', 'integer'],
]);

$neighborhoods = DlsLocation::query()
    ->where('governorate_id', $filters['governorate_id'])
    ->where('district', $filters['district'])
    ->where('village_code', $filters['village_code'])
    ->where('basin_number', $filters['basin_number'])
    ->when($available, /* whereIn('neighborhood_number', published properties …) */)
    ->distinct()
    ->orderBy('neighborhood')
    ->get(['neighborhood', 'neighborhood_number'])
    ->map(fn (DlsLocation $row): array => [
        'neighborhood'        => $row->neighborhood,
        'neighborhood_number' => $row->neighborhood_number,
        'neighborhood_en'     => DlsName::toEnglish($row->neighborhood),
    ])
    ->values();

return response()->json(['data' => $neighborhoods]);
```

Frontend mirror: `dlsNeighborhoods(governorateId, district, villageCode, basinNumber, available)`
— the signature the data-engineer already specified
(`2026-10-13-data-engineer-lead-tables-dls-rework.md:329`), which correctly
includes `basinNumber`. Response type `DlsNeighborhood { neighborhood: string;
neighborhood_number: number; neighborhood_en: string }` next to `DlsBasin`
(`frontend/src/lib/api.ts:106-110`).

---

## 3. Request contract — `POST /api/entrustments` (list your land)

Validated field list after the rework. Rules mirror the current file
(`StoreEntrustmentRequest.php:17-30`) plus the DLS cascade.

| Field | Rule | Status | Notes |
|---|---|---|---|
| `first_name` | `required string max:100` | keep | `:18` |
| `last_name` | `required string max:100` | keep | `:19` |
| `email` | `required email max:255` | keep | `:20` |
| `phone` | `nullable string max:40` | keep | `:21` |
| `property_type_id` | `nullable exists:property_types,id` | keep | `:22` |
| `governorate_id` | `required integer exists:governorates,id` | keep | `:23` — the site governorate, same id the DLS endpoints filter on (`LocationController.php:72`) |
| `dls_district` | `required string max:100` | **add** | cadastral district name from `/api/dls/districts`; stored as `properties.dls_district` (`2026_10_08_000200:18`) |
| `village_code` | `required integer` | **add** | key from `/api/dls/villages` |
| `basin_number` | `required integer` | **add** | key from `/api/dls/basins` |
| `neighborhood_number` | `required integer` | **add** | key from `/api/dls/neighborhoods` |
| `plot_number` | `nullable string max:100` | **add** | free text, deed notation allowed; length matches `properties.plot_number` string(100) (`2026_10_01_000400:33`) |
| `size` | `nullable integer min:1 max:10000000` | keep | `:25` — m² |
| `description` | `required string max:5000` | keep | `:28` |
| `service_type` | `required in:rent,sell` | keep | `:29` — product-analyst D3 keeps sell/rent (`2026-10-13-product-analyst-public-land-lead-forms.md:186-192`) |
| `bedrooms`, `bathrooms` | — | **remove** | silently ignored (see §6) |
| `directorate_id` | — | **remove** | the DLS cascade replaces the site directorate; the admin model already blanks it (`PropertyForm.php:456`) |
| `location` | — | never sent | legacy column, already unruled (`:17-30`) |

## 4. Request contract — `POST /api/property-requests` (find land)

| Field | Rule | Status | Notes |
|---|---|---|---|
| `first_name` / `last_name` / `email` / `phone` / `property_type_id` | as above | keep | `StorePropertyRequestRequest.php:18-22` |
| `governorate_id` | `nullable integer exists:governorates,id` | keep nullable | `:23` — a buyer may search without a location |
| `dls_district` | `nullable string max:100` | **add** | all-or-nothing with the cascade (§5) |
| `village_code` | `nullable integer` | **add** | |
| `basin_number` | `nullable integer` | **add** | |
| `neighborhood_number` | `nullable integer` | **add** | |
| `min_price` / `max_price` | `nullable numeric min:0 max:9999999999.99` | keep | `:27-28` — the decimal(12,2) ceiling is load-bearing (`ApiErrorContractTest.php:92-114`) |
| `min_size` / `max_size` | `nullable integer min:0 max:10000000` | keep | `:29-30` |
| `message` | `nullable string max:5000` | keep | `:33` |
| `bedrooms`, `bathrooms`, `directorate_id` | — | **remove** | ignored |
| `plot_number` | — | **not added** | a buyer does not know a parcel; product-analyst D1 (`…lead-forms.md:147`) |

## 5. Cross-field cascade validation (replaces the directorate check)

Keep the existing `after()` pattern (`StoreEntrustmentRequest.php:38-67`,
`StorePropertyRequestRequest.php:44-93`) but replace `validateDirectorate` with
`validateDlsCascade`:

1. **Guard** — skip if any cascade field already has a base error (mirror
   `StoreEntrustmentRequest.php:49-51`).
2. **Completeness (property-requests only)** — if some but not all of
   `{governorate_id, dls_district, village_code, basin_number, neighborhood_number}`
   are present, add `api.dls_incomplete` on the first missing field. Entrustment
   needs no completeness check: the rules already require all five.
3. **Consistency** — one query:
   `DlsLocation::where(governorate_id, district, village_code, basin_number, neighborhood_number)->exists()`
   (mirror the row lookup in `PropertyForm::resolveDls`, `PropertyForm.php:427-436`).
   If absent, add `api.dls_mismatch` on `neighborhood_number` (the deepest field).
   This single `exists()` replaces the directorate-belongs-to-governorate query
   (`StoreEntrustmentRequest.php:59-66`).
4. **Name derivation** — the server resolves `village`/`basin`/`neighborhood`
   names from the matched `dls_locations` row and stores those, never client
   strings (mirror `PropertyForm.php:447-454`). Extract the row lookup into one
   shared support class used by both FormRequests — the architectural call the
   product-analyst left open (`2026-10-13-handoff-product-analyst-to-api-designer.md:55-57`).
5. **The one collision** — `(village 61, basin 0, number 0)` in `اراضي غرب عمان`
   maps to two names (§1). Deterministic rule: `orderBy('id')->first()`
   (mirror `PropertyForm.php:435-436`). If exactness matters, accept an optional
   `neighborhood` name in the request and include it in the lookup — but that is
   a 1-in-12,160 edge case; the deterministic tiebreak is the pragmatic default.
6. **Keep** `validateRange` on property-requests (`:77-93`) — inverted ranges are
   tested behaviour (`PropertyRequestValidationTest.php:44-62`).

---

## 6. Error response shape and new messages

**Confirmed — the existing envelope and localisation still apply:**

- Validation: `422 {message, errors: {field: [msgs]}}` — Laravel's default is
  deliberately kept (`bootstrap/app.php:60-62`); the shared form handler depends
  on it (`ApiErrorContractTest.php:131-143`).
- 404 / 429 / 500: `{message}` only (`bootstrap/app.php:64-84`); 429 carries
  `Retry-After` (`:68-74`).
- Success: `201 {message}` (`LeadController.php:22,33,40,47`). Writes never wrap
  in `data`; GET collections do. That asymmetry is the house convention — keep it.
- Locale: `Accept-Language` → `ar`/`en` (`SetApiLocaleFromAcceptLanguage.php:26-56`);
  strings live in `lang/{ar,en}/api.php`; validation strings in
  `lang/{ar,en}/validation.php`.

**New messages needed (both `lang/ar/api.php` and `lang/en/api.php`):**

| Key | EN | AR |
|---|---|---|
| `api.dls_mismatch` | The selected cadastral location does not match the chosen governorate and district. | الموقع العقاري المحدد لا يطابق المحافظة والقضاء المختارين. |
| `api.dls_incomplete` | The cadastral location is incomplete. Please select the district, village, basin, and neighborhood. | الموقع العقاري غير مكتمل. يرجى اختيار القضاء والقرية والحوض والحي. |

`api.directorate_mismatch` (`lang/en/api.php:32`, `lang/ar/api.php:32`) becomes
orphaned once both requests drop `directorate_id` — keep it (additive-safe) or
remove it in the same change; nothing else references it.

**New `validation.attributes` entries (both langs, `lang/en/validation.php:205-226`,
`lang/ar/validation.php:34-55`):** `dls_district`, `village_code`, `basin_number`,
`neighborhood_number`, `plot_number`. Also add `district` and `basin_number` —
today a 422 on `/api/dls/villages` (missing `district`) or `/api/dls/basins`
(missing `basin_number`) renders the raw key because neither is in the attributes
map. This is a pre-existing gap the new endpoint inherits.

**No-leak rule:** the new messages are static localised strings; never interpolate
submitted values or SQL into them (`bootstrap/app.php:76-84`;
`ApiErrorContractTest.php:40-51`).

---

## 7. Backwards compatibility

**This is a breaking change to the request contract.** Fields are removed
(`bedrooms`, `bathrooms`, `directorate_id`), new fields are required on
entrustments (`dls_district`, `village_code`, `basin_number`,
`neighborhood_number`), and the meaning of "location" changes from site
directorate to DLS cadastral.

**Why it can still change in place:**
- No versioning anywhere — no `/v1` prefix, no `Accept` versioning, no
  deprecation headers (`routes/api.php:20-43`).
- No read-back — the endpoints are write-only; the success body is a static
  `{message}` (`LeadController.php:36-48`), so no client can discover the schema
  from a GET.
- The only known consumer is the first-party frontend
  (`frontend/src/lib/api.ts:265-271`; `Entrust.tsx:10`; `PropertyRequest.tsx:10`).
  No API keys, no third-party client code in the repo.

**Recommendation:**
1. Change in place, deploy backend + frontend atomically (same release).
2. Make the removed fields **silently ignored**, not `prohibited`: Laravel's
   `validated()` excludes unruled keys, so a stale client sending
   `bedrooms`/`bathrooms`/`directorate_id` still gets `201` and the values are
   dropped. This matches product-analyst AC3 (`…lead-forms.md:309`). Do **not**
   add `prohibited` — it would 422 stale clients for no benefit.
3. Accept that a stale entrust client **will** 422 on the new required DLS
   fields — that is the break. If deployment skew is a risk, ship the DLS
   cascade as nullable on entrustments for one release, then tighten to required.
4. **Condition:** if any external client exists outside this repo, the only safe
   path is a versioned route (e.g. `/api/v2`) or a coordinated cutover. This
   cannot be proven from the code — the owner must confirm.
5. The success envelope is unchanged, so clients that only check status/body
   shape are unaffected.

---

## 8. Security-relevant contract issues

1. **New public data exposure (low).** `/api/dls/neighborhoods` exposes the
   cadastral leaf. It is public government registry data already exposed at three
   levels; the fourth level adds no PII, no coordinates, no owner data. It sits
   under `throttleApi('api')` at **120/min per IP** (`AppServiceProvider.php:35-37`),
   not the 10/hr `leads` limiter — a full-registry scrape (12,160 rows, largest
   response 76 items, §1) is feasible. The data changes only on `dls:import`
   (`ImportDlsLocations.php:83-86`), so **cache the response** (HTTP or query
   cache) and/or tighten the limiter if scraping is a concern.
2. **Rate-limit keying (pre-existing, low).** `throttle:leads` is keyed on IP
   only (`AppServiceProvider.php:39-41`) and `TRUSTED_PROXIES` defaults to empty
   (`bootstrap/app.php:41-46`). Behind a proxy without configuration, every
   visitor shares one bucket — one actor can exhaust the lead forms for the whole
   site, and IP rotation bypasses the limit. The rework neither fixes nor
   worsens this; flag it to the owner.
3. **Cascade lookup cost (low).** Each lead POST adds one `exists()` on
   `dls_locations` with a predicate `(governorate_id, district, village_code,
   basin_number, neighborhood_number)`; the only index is
   `(governorate_id, district, village)` (`2026_10_08_000100:29`). At 12k rows
   this is trivial; add a covering index if lead volume grows or the limiter is
   bypassed.
4. **Mass-assignment (medium, design rule).** `create($request->validated())`
   (`LeadController.php:38,45`) passes only rule keys to `$fillable`
   (`Entrustment.php:13-17`, `PropertyRequest.php:15-19`). Do **not** add
   `village`/`basin`/`neighborhood` name rules to the requests — a client would
   then control stored names (content pollution in the Filament admin). Derive
   names server-side only (§5.4).
5. **`plot_number` is safe.** Free text, stored; if a lead's value is later
   copied into a property and fed to the DLS coordinates fetch, `parcelId()`
   accepts only digits or `digit/digit` and returns null otherwise
   (`DlsCoordinates.php:58-71`) — no injection path into the ArcGIS query.
6. **Error no-leak.** New messages are static (§6); the envelope never exposes
   internals even with `APP_DEBUG=true` (`bootstrap/app.php:76-84`;
   `ApiErrorContractTest.php:40-51`).
7. **No auth/ownership needed.** Write-only, no read-back, no lead GET routes
   (`routes/api.php:36-43`); admin access is Filament-gated. Nothing to add.

---

## 9. Assumptions (state explicitly)

1. **This task supersedes product-analyst D2.** The handoff said "do not build
   `/api/dls/neighborhoods` yet" (`2026-10-13-handoff-product-analyst-to-api-designer.md:38-41`);
   this task's brief (full 6-level cascade "matching the properties table")
   overrides it. The endpoint is in scope.
2. **Only the first-party frontend consumes these endpoints.** Cannot be proven
   from the repo; the owner must confirm before the in-place break (§7).
3. **The DLS import has run in production** (12,160 rows in the source file;
   `DlsImportTest.php:32` asserts >10,000). An empty `dls_locations` makes the
   entrustment form unsubmittable (required cascade).
4. **`dls_district` is the request field name** (matches the properties column
   `2026_10_08_000200:18`, the filter param `PropertyController.php:46`, and both
   prior specs). The endpoint response keeps `district` — renaming it would break
   the existing public endpoint.
5. **The single neighborhood collision is acceptable** with a deterministic
   `orderBy('id')->first()` tiebreak (§5.5).
6. **`governorate_id` stays required on entrustments and nullable on
   property-requests** (current contract, `StoreEntrustmentRequest.php:23` vs
   `StorePropertyRequestRequest.php:23`); the DLS cascade is required on
   entrustments and all-or-nothing on property-requests.
7. **`service_type` stays** (product-analyst D3, `…lead-forms.md:186-192`).
8. **No idempotency key is added.** The lead POSTs are not idempotent — a network
   retry double-submits. Out of scope for this rework; recommend a client
   idempotency key later if duplicates are observed.

---

## 10. Handoff

Contract handed to `backend-engineer` (implementation) and `frontend-engineer`
(consumption): `audits/2026-10-13-handoff-api-designer-to-backend-engineer.md`.