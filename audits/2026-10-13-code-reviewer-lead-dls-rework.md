# Code review — public lead forms reworked onto the DLS cadastral cascade

**Date:** 2026-10-13
**Reviewer:** code-reviewer (read-only; no files edited outside `audits/`)
**Scope:** `StoreEntrustmentRequest`, `StorePropertyRequestRequest`, `LeadController`,
`App\Support\DlsCascade`, `Entrustment` / `PropertyRequest` / `DlsLocation` models,
the two `2026_10_13_*` migrations, lead factories, Filament lead tables, lang
`api.php`, lead tests, and the two frontend lead pages.
**Question:** is this change correct, complete, and safe to ship?

## Verdict

**No blocking defect found.** The validator, the name-resolution path, the
migration ordering, `$fillable`, and the forced `service_type` are all correct as
written, and I reproduced the green suite (156 tests / 523 assertions). The
findings below are a **test gap** (medium) and three low/informational notes. This
is a short review because the change is small and largely sound — I did not find
invented problems to pad it.

## Summary

| # | Severity | Finding | Location |
|---|----------|---------|----------|
| 1 | **Medium** | The two deepest cascade branches — `village_code` mismatch and `basin_number` mismatch — have **no test**. Only the "missing parent" and "district mismatch" branches are covered. | `app/Support/DlsCascade.php:66-70`, `:72-74` |
| 2 | **Low** | `service_type` is forced via array-union with the wrong operand order: it is safe *only* because no rule validates the field. Add a rule later and the client value silently wins, contradicting the comment. | `app/Http/Controllers/Api/LeadController.php:41` |
| 3 | **Low** | The destructive `directorate_id` drop ships in the **same release** as the code switch, against the data-engineer's "add before remove, drop in a later cleanup migration" guidance. Only matters for a live DB + rolling deploy. | `database/migrations/2026_10_13_000200_...:23,28` |
| 4 | **Info** | Orphaned validation-attribute keys `bedrooms`/`bathrooms` left behind after the columns were dropped. | `lang/en/validation.php:215-216`, `lang/ar/validation.php:44-45` |
| 5 | **Info** | No regression test that a client-supplied `village`/`basin` name is discarded (the stated anti-spoof invariant is untested). | `tests/Feature/LeadApiTest.php:77-117` |
| 6 | **Info** | Legacy lead rows lose their only location in the admin list (both `directorate_id` and free-text `location` are no longer surfaced). Affects pre-existing rows only. | `EntrustmentsTable.php:23-27`, `PropertyRequestsTable.php:23-26` |

## Answers to the specific questions

1. **Can a client persist a location that disagrees with its codes / reach an
   unvalidated state?** No. Names are never taken from the client: `village` and
   `basin` are absent from both rule sets (`StoreEntrustmentRequest.php:17-32`,
   `StorePropertyRequestRequest.php:17-36`), so `validated()` strips them before
   `withNames()` fills them from `dls_locations` (`DlsCascade.php:99,108,119`).
   `dls_district`, though client-supplied, is checked to exist for the chosen
   governorate (`:54`) and then overwritten with the registry value (`:99`). Every
   code is checked against its parent chain (`:54`, `:66`, `:72`). The
   `hasAny([...])` skip guard (`:31`) is correct: it only short-circuits when a
   *basic* rule already failed on one of the four DLS fields, and in that case the
   request is rejected anyway, so no bad row can persist. I could not construct an
   input that passes validation but stores an inconsistent row.
2. **Migration order / `$fillable`.** No lead model lists a dropped column —
   `Entrustment.php:13-17` and `PropertyRequest.php:15-20` contain neither
   `bedrooms`, `bathrooms`, nor `directorate_id`. A codebase-wide search found no
   remaining reference to those columns on the lead path (all remaining hits are
   on `properties`, which keeps them). The migrations order correctly (`000100`
   adds DLS columns before `000200` drops the house/directorate columns) and
   `000200` runs green on SQLite — I re-ran the suite from scratch (see evidence).
3. **Mass-assignment of `service_type`.** Watertight *today*. `service_type` is
   not in the rules, so `validated()` cannot contain it and the union yields
   `'sell'`; `LeadApiTest.php:161-183` proves a posted `rent` still stores
   `sell`. But see finding #2 — the operand order is not what the comment implies.
4. **Leftover references.** None on the lead path. `directorate_id` / `bedrooms` /
   `bathrooms` survive only on `properties` and the site-directorate admin
   resource, which are out of scope and still valid.

## Detail

### 1. Medium — `village_code` and `basin_number` mismatch branches are untested

`PropertyRequestValidationTest.php` covers the district-from-another-governorate
case (`:145-160`), village-without-district (`:116-126`) and basin-without-village
(`:128-143`). It does **not** cover the two branches that actually enforce "this
code belongs to its parent":

- `DlsCascade.php:66-70` — a `village_code` that is a valid integer but does not
  exist under the chosen governorate/district.
- `DlsCascade.php:72-74` — a `basin_number` that exists but not under the chosen
  village.

**Trigger (constructible over the public API):** create a DLS row for
`(G, D, V=1234, B=7)`, then `POST /api/property-requests` with a valid body plus
`governorate_id=G`, `dls_district=D`, `village_code=9999`. Expected `422`
`errors.village_code`; nothing asserts it. Same shape with a valid `village_code`
but a wrong `basin_number` targets `:72-74`.

**Why it matters:** these two lines are the whole point of the rework and they are
the only branches a future edit could break without any test turning red. The
frontend dropdowns make them hard to hit by hand, but the endpoints are public.

**Fix in one line:** add one test per branch posting a code that belongs to a
*different* parent and assert `assertJsonValidationErrors(['village_code'])` /
`['basin_number']`.

### 2. Low — `service_type` array-union operand order is backwards for its intent

`LeadController.php:41`:

```php
Entrustment::create(DlsCascade::withNames($request->validated()) + ['service_type' => 'sell']);
```

`+` keeps the **left** operand on key collision, so `validated()['service_type']`
would win over the forced `'sell'` if the key were ever validated. It is safe only
because `service_type` has no rule today. The comment above it ("forced here so it
cannot be spoofed through the payload") will stop being true the moment someone
adds a rule to accept the field. Writing `['service_type' => 'sell'] + $validated`
makes the intent order-independent.

**Not currently exploitable** — `LeadApiTest.php:161-183` passes.

### 3. Low — `directorate_id` dropped in the same release as the code switch

`2026_10_13_000200_...:23,28` drops `directorate_id` from both lead tables. The
data-engineer review explicitly recommended the opposite sequencing: null it on
new rows now, *keep the column*, and drop it in a later cleanup migration
(`audits/2026-10-13-data-engineer-lead-tables-dls-rework.md:179-187`). The
migration docstring acknowledges the data loss and says to archive live rows.

**Trigger:** a rolling/zero-downtime deploy that runs `php artisan migrate` for
`000200` while old app instances are still serving — those instances still list
`directorate_id` in `$fillable`, so their inserts fail with a SQL error (500) until
they are replaced. This is a deploy-ordering hazard, not a code defect, and it is
moot for a fresh database (this repo has no commits and no live data).

**Fix in one line:** either confirm a stop-the-world migrate, or split this into a
later cleanup migration as the data-engineer advised.

### 4. Info — orphaned `bedrooms`/`bathrooms` validation attributes

`lang/en/validation.php:215-216` and `lang/ar/validation.php:44-45` still define
the `bedrooms`/`bathrooms` display names, but no request rule references them on the
lead path (and the properties form uses `maxValue`, not a validation rule). These
are dead keys now. Harmless; delete if you want the lang files tidy. (Same class of
cleanup the data-engineer already flagged.)

### 5. Info — the anti-spoof invariant is not directly tested

`test_it_stores_an_entrustment` (`LeadApiTest.php:106-116`) proves name *resolution*
works, but no test posts `village=<wrong>` / `basin=<wrong>` and asserts the stored
names come from the registry. The invariant holds by construction (those keys are
stripped by `validated()`), so this is a regression-guard gap, not a live hole.

### 6. Info — legacy rows lose their location in the admin list

The lead tables now show `governorate` / `dls_district` / `village` / `basin`
(`EntrustmentsTable.php:23-27`) and no longer surface `directorate_id` or the
free-text `location`. Rows created before the structured-location migration
(`2026_10_08_134844/134845`) have those DLS columns null, so staff see a blank
location for them. The data-engineer flagged this ("historical rows stay null").
New rows are unaffected. No action needed unless historical leads matter.

## What I verified

Commands run in `/home/admin/AGY/randestate/backend` (PHP 8.5.11) and
`/home/admin/AGY/randestate/frontend`:

- `php artisan test --compact` → `{"result":"passed","tests":156,"passed":156,"assertions":523,"duration_ms":10722}`
  (independently reproduces the reported suite, migrations included).
- `php artisan test --compact tests/Feature/LeadApiTest.php tests/Feature/PropertyRequestValidationTest.php`
  → `{"result":"passed","tests":27,"passed":27,"assertions":79}`.
- `vendor/bin/pint --test app/Support/DlsCascade.php app/Http/Requests/StoreEntrustmentRequest.php app/Http/Requests/StorePropertyRequestRequest.php app/Http/Controllers/Api/LeadController.php app/Models/Entrustment.php app/Models/PropertyRequest.php app/Models/DlsLocation.php`
  → `{"tool":"pint","result":"passed"}`.
- `npm run build` in `frontend/` (tsc `--noEmit` + vite) → `✓ 1970 modules transformed`, `✓ built in 318ms`.
- Codebase search for `bedrooms|bathrooms|directorate` across
  `backend/app backend/database backend/tests backend/lang frontend/src` —
  remaining hits are all on `properties` / the Directorates resource; none on the
  lead path.
- Grepped the tests for `village_code` / `basin_number` / `dls_mismatch` to confirm
  finding #1 (no test exercises the mismatch branches).
- Read every file in scope plus the surrounding migrations and the sibling
  data-engineer audit.

## What I did not verify

- **MySQL.** The suite runs on SQLite (`phpunit.xml:DB_CONNECTION=sqlite`). The
  destructive `dropConstrainedForeignId` + `dropColumn` combination was only
  observed on SQLite; MySQL DDL was reasoned about, not executed.
- **Ad-hoc execution of the two untested branches (finding #1).** I reviewed the
  SQL logic in `DlsCascade::query()` but did not run a request against a mismatched
  `village_code`/`basin_number` — doing so would require adding a test file, which
  is outside this read-only review's remit. Treat finding #1 as "uncovered", not as
  "known broken".
- **Manual browser check** of the two cascading lead forms.
- I did not re-run `pint --dirty` (no git baseline); I ran `pint --test` on the
  changed files instead, which passed.
