# Spec — Full land rework of the two public lead-capture forms

**Date:** 2026-10-13
**Agent:** product-analyst
**Scope:** `frontend/src/pages/Entrust.tsx`, `frontend/src/pages/PropertyRequest.tsx`,
`backend/app/Http/Requests/StoreEntrustmentRequest.php`,
`backend/app/Http/Requests/StorePropertyRequestRequest.php`,
`backend/app/Models/Entrustment.php`, `backend/app/Models/PropertyRequest.php`,
plus their migrations and Filament lead tables.
**Status:** SPEC ONLY — no files edited. Implementation is a separate, approved step.

---

## Summary

| # | Decision | Recommendation | Type | Biggest blast radius |
|---|---|---|---|---|
| D1 | Field set | Remove `bedrooms`/`bathrooms` + `directorate_id`; add DLS cadastral fields | product | migration + both forms + both requests + admin tables |
| D2 | Location depth | **Subset** gov → district → village → basin (+ `plot_number` free text on Entrust only). No neighborhoods. | product | none new (endpoints exist) |
| D3 | `service_type` | **Keep** sell/rent | product | none |
| D4 | Area unit | Ask & store **m²**, show live dunam equivalent | product | label only |
| D5 | Buyer price/size ranges | **Keep** min/max both | product | none |
| D6 | Wording | land-appropriate labels (table below) | product | i18n only |

The three scope-changing assumptions are in **Open questions** — read those before building.

---

## Verified facts (citations)

Everything in this section was read from the code, not assumed.

- Both forms collect `bedrooms` + `bathrooms` today:
  `frontend/src/pages/Entrust.tsx:23-24,189-207`,
  `frontend/src/pages/PropertyRequest.tsx:26-27,219-238`.
- Both use the generic site location block `governorate_id` + `directorate_id`:
  `Entrust.tsx:142-175`, `PropertyRequest.tsx:133-166`.
- Entrust requires a governorate; PropertyRequest does not:
  `StoreEntrustmentRequest.php:23` + `Entrust.tsx:144` vs
  `StorePropertyRequestRequest.php:23` (nullable, no `required` in `PropertyRequest.tsx:135`).
- Public DLS endpoints that exist: `GET /api/dls/districts|villages|basins`
  with the exact parent filters — `backend/routes/api.php:22-24`,
  `backend/app/Http/Controllers/Api/LocationController.php:69-183`.
- There is **no** neighborhoods endpoint: `backend/routes/api.php:20-27` lists
  only districts/villages/basins; no `neighborhood` route anywhere in
  `backend/routes`.
- The public search filter's cascade is governorate → district → village → basin
  (no neighborhood), and it queries with `available=true`:
  `frontend/src/components/FilterBar.tsx:60-71`.
- The admin property form's cascade is the full 6 levels and it queries
  `dls_locations` directly for neighborhoods (no HTTP):
  `PropertyForm.php:105-167` and `PropertyForm.php:383-395` (`neighborhoodOptions`).
- The admin DLS resolver stores names server-side and forces
  `directorate_id = null` — "cards show governorate — village, no site directorate":
  `PropertyForm.php:444-456`.
- `dls_locations` holds `district`, `village`, `village_code`, `basin`,
  `basin_number`, `neighborhood`, `neighborhood_number`:
  `backend/database/migrations/2026_10_08_000100_create_dls_locations_table.php:19-26`.
- Lead tables today have `governorate_id` + `directorate_id` + legacy free-text
  `location` and the house columns:
  `2026_10_01_000700_create_entrustments_table.php:18-23`,
  `2026_10_01_000800_create_property_requests_table.php:18-24`,
  `2026_10_08_134844_add_structured_location_to_entrustments_table.php:14-20`.
- `Entrustment`/`PropertyRequest` `$fillable` include `directorate_id`,
  `bedrooms`, `bathrooms`: `Entrustment.php:13-17`, `PropertyRequest.php:15-19`.
- Entrust `service_type` is a `rent|sell` enum: `StoreEntrustmentRequest.php:29`,
  migration `:23`; the page title is literally "List land for sale or rent":
  `frontend/src/lib/i18n.tsx:45,237`.
- Area is stored/entered in m² and displayed as dunam ≥1000 m² via `formatArea()`:
  `frontend/src/lib/format.ts:36-45`; admin label "Area (m²)" `PropertyForm.php:83`;
  filter label "Area (m²)" `i18n.tsx:368`.
- Buyer ranges are already cross-validated (inverted min/max rejected):
  `StorePropertyRequestRequest.php:27-30,44-93`; tested in
  `tests/Feature/PropertyRequestValidationTest.php:44-62`.
- Admin lead tables show `directorate.name_ar`:
  `backend/app/Filament/Resources/Entrustments/Tables/EntrustmentsTable.php:24`,
  `.../PropertyRequests/Tables/PropertyRequestsTable.php:24`.
- Existing tests assert the `directorate_id` contract and will need rewriting:
  `tests/Feature/LeadApiTest.php:114-129,160-183`,
  `tests/Feature/PropertyRequestValidationTest.php:79-113`.
- Rate limiting is `throttle:leads` (10/hr): `backend/routes/api.php:40-43`.

---

## Goal

Let a land owner or land buyer submit a public lead with a **land-shaped location
(DLS cadastral)** and **land-shaped attributes**, so the sales team receives
matchable, no longer house-specific data.

## Non-goals (strict)

1. **No neighborhoods level** on these forms (D2) — no new `/api/dls/neighborhoods`
   endpoint in this change. Note it as a future addition if exact-parcel auto-fetch
   from a lead is ever needed.
2. **No latitude/longitude on lead forms** — coordinates are an admin-only,
   per-listing concern (`PropertyForm.php:169-181`).
3. **No new lead columns backfill** — legacy rows keep `location` and stay valid;
   no data migration/cleanup.
4. **No change to the public search filter, the property detail page, or the
   property catalogue.** (The `PropertyCard.tsx:66-77` bedroom/bathroom render is
   dead for land but is out of scope.)
5. **No sale-only pivot** (D3) — the sell/rent toggle and its copy stay.
6. **No new dependencies, no new auth, no file uploads.**
7. **No admin create/edit forms for leads** — the two Filament resources are
   list-only today (`EntrustmentResource.php:36-41`); this change only updates
   their table columns.

---

## Proposed solution (decisions)

### D1 — Exact field set after rework

**Entrust** (`POST /api/entrustments`):

| Field | Status | Required | Notes |
|---|---|---|---|
| `first_name` | keep | yes | `Entrust.tsx:66-75` |
| `last_name` | keep | yes | |
| `email` | keep | yes | |
| `phone` | keep | no | labelled optional |
| `service_type` | keep | yes | D3 |
| `property_type_id` | keep | no | "Land type" `Entrust.tsx:125` |
| `governorate_id` | keep | yes | retains existing contract |
| `dls_district` | **ADD** | yes | replaces `directorate_id` |
| `village_code` | **ADD** | no | int |
| `basin_number` | **ADD** | no | int |
| `plot_number` | **ADD** | no | free text, deed notation allowed |
| `size` | keep | no | m², D4 |
| `description` | keep | yes | `Entrust.tsx:210-218` |
| `directorate_id` | **DROP** | — | |
| `bedrooms` / `bathrooms` | **DROP** | — | |
| `location` | leave column | — | legacy, never sent |

**PropertyRequest** (`POST /api/property-requests`):

| Field | Status | Required | Notes |
|---|---|---|---|
| `first_name` / `last_name` / `email` | keep | yes | |
| `phone` | keep | no | `PropertyRequest.tsx:106` |
| `property_type_id` | keep | no | buyer may want "any" |
| `governorate_id` | keep | no | stays optional (`:23`) |
| `dls_district` | **ADD** | no | |
| `village_code` | **ADD** | no | |
| `basin_number` | **ADD** | no | |
| `plot_number` | **not added** | — | buyer doesn't know a parcel |
| `min_price` / `max_price` | keep | no | D5 |
| `min_size` / `max_size` | keep | no | D5 |
| `message` | keep | no | `PropertyRequest.tsx:240-246` |
| `directorate_id` | **DROP** | — | |
| `bedrooms` / `bathrooms` | **DROP** | — | |

**Reasoning:** the owner form (Entrust) describes *this specific plot*, so it earns
a required district and an optional parcel number. The buyer form describes
*intent*, so every location field is optional — a buyer who knows only
"الزرقاء" must still be able to submit.

### D2 — Location capture: **subset, not the full 6-level cascade**

**Recommendation: adopt governorate → district → village → basin, plus an
optional free-text `plot_number` on Entrust. Do not build neighborhoods.**

Why:
- The public cascade already in front of buyers is exactly these four levels
  (`FilterBar.tsx:60-71`). Reusing its vocabulary means one shared component and
  no new concepts for the user.
- The admin is the only place that needs neighborhood, and it reads
  `dls_locations` directly with no HTTP (`PropertyForm.php:383-395`) — proof the
  level is an internal precision concern, not a public one.
- Lead value: a lead is a phone call, not a listing. Requiring the 5th and 6th
  cadastral levels on a public form trades submissions for data the agent can
  confirm on the call.

**Cost of the missing neighborhoods endpoint (measured, not guessed):** one
controller method (~35 lines, a near-copy of `dlsBasins` at
`LocationController.php:148-183`), one route (`routes/api.php`), one `api.ts`
method (mirroring `api.ts:237-251`), one query hook (mirroring `queries.ts:82-94`),
one `<select>`. It is cheap *if wanted*; it is not needed to ship.

**Critical implementation detail:** the lead forms must call the DLS hooks with
`available = false` (the default), unlike the search filter which passes `true`
(`FilterBar.tsx:60-71`). A seller's land may have no published listing yet, so
restricting to "areas with published properties" would hide valid districts.

### D3 — `service_type`: **keep sell/rent**

Renting land (agricultural lease, investment land) is a real Jordanian case; the
page title already promises it (`i18n.tsx:45,237`), the enum supports it
(`migration:23`), and the admin table renders it (`EntrustmentsTable.php:27-31`).
Switching to sale-only would force page-title, nav and home-copy edits for no
data gain. **Marked as a product choice.**

### D4 — Area unit: **ask and store m², show a live dunam equivalent**

The rest of the app is m²: storage, admin input (`PropertyForm.php:83`), filter
(`${t('form.sizeRange')}` "Area (m²)", `i18n.tsx:368`), and `formatArea()` converts
to dunam only for display ≥1000 m² (`format.ts:41-45`).

Recommendation: keep a single numeric m² input, and render a read-only hint
underneath using the existing helper, e.g. `600` → "0.6 dunam", `3000` →
"3 dunam". **Do not add an m²/dunam toggle in v1** — it doubles validation and
risks unit-confusion bugs, against zero storage benefit. If the owner tells us
sellers quote dunam natively, the toggle is a small follow-up, not a rewrite.
**Marked as a product choice; the strongest open question (Q2).**

### D5 — PropertyRequest ranges: **keep all four**

They are already validated (`StorePropertyRequestRequest.php:27-30,77-93`) and
tested (`PropertyRequestValidationTest.php:44-62`), and they give the sales team
a real filter. Removing them lowers lead quality and creates churn. Only change:
label the size range as m² (with the same dunam hint). **Marked as a product
choice.**

### D6 — Land-appropriate wording

| Key | Action | Value (EN / AR) |
|---|---|---|
| `form.size` | edit | `Area (m²)` / `المساحة (م²)` — unchanged; hint added below |
| `label.district` | add | `Cadastral district` / `القضاء العقاري` |
| `label.village` | add | `Village` / `القرية` |
| `label.basin` | add | `Basin` / `الحوض` |
| `label.plotNumber` | add | `Plot number (optional)` / `رقم القطعة (اختياري)` |
| `form.chooseDistrict` | add | `Choose district…` / `اختر القضاء العقاري…` |
| `form.chooseVillage` | add | `Choose village…` / `اختر القرية…` |
| `form.chooseBasin` | add | `Choose basin…` / `اختر الحوض…` |
| `form.plotNumberPlaceholder` | add | e.g. `15/55` / `15/55` |
| `form.areaDunamHint` | add | `≈ {value} dunam` / `≈ {value} دونم` |
| `label.directorate`, `form.chooseDirectorate` | remove from these forms | (may stay in i18n if used elsewhere) |
| `label.bedrooms`, `label.bathrooms` | leave | still referenced by `PropertyCard.tsx:66-77` |

`entrust.intro`, `entrust.success`, `request.intro`, `request.success`,
`form.description`, `form.descriptionPlaceholder` are already land-worded
(`i18n.tsx:144-166,336-368`) — no change.

---

## Data and model impact

**Migration (new), one for each table** — additive, nullable, no backfill:

```
dls_district    string(100)  nullable
village         string(150)  nullable   -- derived server-side
village_code    unsignedInteger nullable
basin           string(150)  nullable   -- derived server-side
basin_number    unsignedInteger nullable
plot_number     string(50)   nullable   -- entrustments only
```

- `governorate_id`, `directorate_id`, `location` stay as-is. `directorate_id`
  becomes unused (left null), matching the admin model
  (`PropertyForm.php:456`); do not drop it in this change.
- **Models:** add the new columns to `$fillable` on `Entrustment.php:13-17` and
  `PropertyRequest.php:15-19`. Remove `bedrooms`/`bathrooms` from `$fillable`
  (columns may stay). Keep the `directorate()` relations.
- **Server derives names:** the request accepts `village_code`/`basin_number`
  and resolves `village`/`basin` from `dls_locations`, exactly as
  `resolveDls()` does (`PropertyForm.php:427-454`). Never trust a client-sent
  name. Reuse a small shared resolver rather than a second divergent copy.
- **Filament tables:** replace the `directorate.name_ar` column
  (`EntrustmentsTable.php:24`, `PropertyRequestsTable.php:24`) with the DLS
  location (e.g. `dls_district` / `village` / `basin` / `plot_number`). Drop
  nothing else; existing `size`, `service_type`, price columns stay
  (`EntrustmentsTable.php:26-31`, `PropertyRequestsTable.php:26-33`).

**API contract** (request bodies only; 201 `{message}` and 422
`{message, errors}` envelopes are unchanged):

```jsonc
// POST /api/entrustments
{
  "first_name": "…", "last_name": "…", "email": "…", "phone": "…",
  "service_type": "sell" | "rent",
  "property_type_id": 3,
  "governorate_id": 1, "dls_district": "اراضي عمان",
  "village_code": 1001, "basin_number": 1,
  "plot_number": "15/55",
  "size": 3000, "description": "…"
}

// POST /api/property-requests
{
  "first_name": "…", "last_name": "…", "email": "…", "phone": "…",
  "property_type_id": 3,
  "governorate_id": 1, "dls_district": "اراضي عمان",
  "village_code": 1001, "basin_number": 1,
  "min_price": 100000, "max_price": 300000,
  "min_size": 400, "max_size": 900, "message": "…"
}
```

**Cross-field validation (in `after()`, mirroring the existing
`validateDirectorate`/`validateRange` pattern, `StoreEntrustmentRequest.php:38-67`):**

1. if `dls_district` present → (`governorate_id`, `dls_district`) must exist in `dls_locations`;
2. if `village_code` present → `dls_district` required; triple must exist;
3. if `basin_number` present → `village_code` required; quadruple must exist;
4. derive `village`, `basin` from the matched row (Entrust can also derive `plot_number`? — no, it is free text).

---

## Acceptance criteria

**Entrust** (`POST /api/entrustments`):

1. Given a valid payload with all required fields and a valid DLS cascade, when submitted, then the response is `201` and the row stores `governorate_id`, `dls_district`, `village`, `village_code`, `basin`, `basin_number`, `plot_number`, `size`, `service_type`.
2. Given the form is rendered, then no control for `bedrooms` or `bathrooms` exists, and no `directorate` control exists.
3. Given `directorate_id` is sent in the payload, then the request still succeeds and the value is ignored/not stored (backward-compat) — or is rejected as unknown; **pick one and test it** (recommend: ignore, so old cached clients don't 422).
4. Given `first_name`, `last_name`, `email`, `governorate_id`, `service_type`, or `description` is missing, then the response is `422` naming that field.
5. Given `service_type = "lease"`, then `422` on `service_type`.
6. Given `governorate_id` does not exist, then `422` on `governorate_id`.
7. Given `dls_district` is absent (it is required here), then `422` on `dls_district`.
8. Given `village_code` is sent without `dls_district`, then `422` on `dls_district`.
9. Given `basin_number` is sent without `village_code`, then `422` on `village_code`.
10. Given `dls_district` is valid for governorate A but `governorate_id` is B, then `422` on `dls_district`.
11. Given `village_code` belongs to a different district, then `422` on `village_code`.
12. Given `basin_number` belongs to a different village, then `422` on `basin_number`.
13. Given a valid `village_code`/`basin_number`, then the stored `village`/`basin` names equal the `dls_locations` row, not any client-sent name.
14. Given `size` is `0` or `> 10000000`, then `422` on `size`.
15. Given `size = 3000`, then the form shows a dunam hint of `3` (display only; stored value stays `3000`).
16. Given the governorate select changes, then each child select below it is cleared and disabled until its parent is chosen.
17. Given the district list is loading, then the district select shows a loading/disabled state and does not error.

**PropertyRequest** (`POST /api/property-requests`):

18. Given a valid payload, then `201` and the row stores the DLS fields and both ranges.
19. Given the form is rendered, then no `bedrooms`, `bathrooms`, or `directorate` control exists.
20. Given no location fields at all, then the request succeeds (all optional).
21. Given `village_code` without `dls_district`, or `basin_number` without `village_code`, then `422` on the missing parent.
22. Given an inverted price range or inverted size range, then `422` on `max_price`/`max_size` (existing behavior preserved).
23. Given `min_price = max_price`, then `201` (existing behavior preserved).
24. Given omitted min/max bounds, then `201` (open-ended, preserved).

**Cross-cutting:**

25. Given 11 requests within an hour from one IP, then the 11th is `429` (`throttle:leads` preserved).
26. Given the admin Entrustments/PropertyRequests list, then it shows the DLS location, not the site directorate.
27. Given the language is Arabic or English, then all new labels render in that language (both `i18n.tsx` blocks).
28. Given a legacy row with only free-text `location` and null DLS fields, then the admin list still renders it without error.

## Edge cases and risks

- **Empty district list.** If `dls_locations` has no rows for a governorate,
  Entrust's required `dls_district` makes the form unsubmittable. Operational
  precondition: the DLS import has run (asserted `> 10000` rows,
  `DlsImportTest.php:32`) and all 12 governorates are mapped
  (`config/dls.php:20-33`). Handle the empty case in the UI (show a helper, not
  a silent dead end).
- **District names are Arabic strings.** Storage/compare is on the Arabic
  `district` value (matches `Property.dls_district`); display uses
  `localized(district, district_en)` as in `FilterBar.tsx:163`.
- **Stale children.** Changing governorate/district/village must clear all
  descendants, as the admin form does (`PropertyForm.php:110-149`).
- **Unit confusion.** m²-only input risks a seller typing "3" meaning 3 dunam.
  The live hint mitigates but does not eliminate this (Q2).
- **Legacy clients.** Old cached frontends may still send `bedrooms`/
  `bathrooms`/`directorate_id`; the server should tolerate (ignore) rather than
  422, to avoid breaking in-flight sessions (AC3).
- **Trust/safety:** both endpoints are unauthenticated and free-text; they are
  already rate-limited (`routes/api.php:40-43`) and `description`/`message` are
  capped at 5000 chars (`StoreEntrustmentRequest.php:28`,
  `StorePropertyRequestRequest.php:33`). No new PII is collected, but new
  location data is more precise — admin views are access-controlled by Filament.
  No new consent/reporting requirement is introduced.

---

## Open questions (ordered by how much the answer changes the work)

1. **Is `dls_district` required on Entrust?** If land owners do not know their
   cadastral district, making it required will cost submissions. **Changes:**
   one validation rule + one UI `required`. Default assumed: required.
   *If the answer is "make it optional", D1 and AC7/8/10 shrink.*
2. **Do users quote land in dunam, not m²?** If yes, an m²/dunam toggle may be
   needed, which adds a conversion + validation surface (D4, AC15). Default
   assumed: m² with a hint.
3. **Must a lead support exact-parcel auto-fetch later?** If yes, the
   neighborhoods level + endpoint moves into scope (D2, non-goal 1).
4. **Should §Rent stay on Entrust?** Assumed yes (D3). If the pivot intends
   sale-only, page title + copy + enum + admin column all change together.
5. **Admin display:** confirm the sales team wants DLS names (district/village/
   basin) on the lead lists rather than the site directorate they see today.

---

## Effort (rough)

Assuming the subset cascade (D2) and reuse of an extracted shared resolver:

| Slice | Work | Est. |
|---|---|---|
| Migration ×2 + models | additive columns, fillable | ~2h |
| Shared DLS cascade resolver + both FormRequests | validation + name derivation | ~4h |
| Shared `<DlsCascade>` frontend component + both pages | reuses `useDls*` hooks | ~4h |
| i18n labels (AR + EN) | ~10 keys | ~1h |
| Filament table columns ×2 | swap directorate → DLS | ~1h |
| Tests (rewrite `LeadApiTest`, `PropertyRequestValidationTest`; add cascade cases) | | ~4h |
| **Total** | | **~2.5–3 dev-days** |

**Assumptions that make this true:** DLS import already run; no neighborhoods
endpoint; no backfill; no admin edit form for leads. Adding neighborhoods (D2
alternative) adds ~0.5 day. Adding a unit toggle (D4 alternative) adds ~0.5 day.
