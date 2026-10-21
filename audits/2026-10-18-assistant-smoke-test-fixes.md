# Manual smoke test — round 1 fixes (assistant)

Date: 2026-10-18
Scope: five findings from the owner's manual smoke test of `/properties`,
`/request`, `/entrust` (the gate set by the Phase 1/2 and a11y audits).

Verification environment: vite dev :5173 + `php artisan serve` :8000, local
MySQL `randestate`, headless Chromium (Playwright 1.64.1, installed this
session for repro — no project dependency added).

---

## 1. Server error (500) on /request and /entrust submissions — FIXED

**Root cause:** the two 10-13 lead-table migrations were `Pending` on the
local database while the code that writes the new columns was already
running:

```
2026_10_13_000100_add_dls_columns_to_lead_tables .. [1] Ran      ← expected
2026_10_13_000100_add_dls_columns_to_lead_tables .. Pending     ← actual
2026_10_13_000200_drop_house_fields_from_lead_tables .. Pending
```

`backend/storage/logs/laravel.log:86152+` — `SQLSTATE[42S22]: Unknown column
'dls_district' in 'field list'` on inserts into `property_requests` and
`entrustments`. The suite never caught it: feature tests run on in-memory
SQLite with `RefreshDatabase`, which always applies the full migration set.

**Fix:** `php artisan migrate --force` — additive columns first, destructive
drop second. Safe in this order because the running code no longer reads the
dropped columns (the 10-13 handoff's stated staging sequence).

**Verified:**

```
POST /api/entrustments      → 201 {"message": "تم استلام عرضك."}
POST /api/property-requests → 201 {"message": "تم استلام طلبك."}
```

Same payload shapes that previously 500'd (taken from the log entries).

**Deploy note:** this is exactly the hazard the 10-13 handoff queued —
the same failure will hit staging/production if code deploys before
migrations. Order stays: backup lead tables → deploy code → run migrations →
verify.

## 2. Submit gives no visible feedback when a server error returns — FIXED

`LeadForm.jsx` (`useLeadSubmit`): the form-level banner sits above the form;
the submitter is at the bottom, so a 5xx appeared to do nothing. Field errors
and the success banner already scroll themselves into view (both move focus).
Added: when `formError` is set, `window.scrollTo(0, 0)`.

**Verified (headless, forced 500 via route interception on `POST /api/contacts`):**

```
scrollY before submit: 326
scrollY after submit:  0 | banner: [ 'عمليه فشلت' ]
page errors: none
```

## 3. Type filter offers types with zero listings — FIXED

`FilterBar` already restricts locations to those with published properties
(“so a pick can never be a dead end”) but called `usePropertyTypes()`
unrestricted. Types `4,7,8,9,10,11` have zero published listings.

**Change (mirrors the five existing `available=` endpoints exactly):**

- `LocationController::propertyTypes()` — accepts `?available=1`,
  `whereHas('properties', fn ($p) => $p->published())`
- `frontend/src/lib/queries.js` — `usePropertyTypes(available = false)` +
  query key carrying the flag (same shape as `governorates`)
- `frontend/src/lib/api.js` — `propertyTypes(available)` appends the query
- `FilterBar.jsx` — calls `usePropertyTypes(true)`
- `Entrust.jsx` / `PropertyRequest.jsx` unchanged (default `false`): an owner
  can still entrust or request a type that is not currently listed

**Verified:**

- New test `test_available_property_types_excludes_those_without_published_properties`
  in `LocationApiTest.php` (mirrors the five existing available- tests)
- `vendor/bin/pint --dirty` passed; `php artisan test --compact` **169/169**
- Live endpoint: no flag → 11 types; `?available=1` → 5 (ids 6,5,2,3,1)
- Headless browser: dropdown contains exactly
  `أرض استثمار | أرض بنائية | أرض تجارية | أرض زراعية | أرض سكنية`

## 4. “Broken page” when filtering by a type with no data — NOT REPRODUCED

Could not reproduce in current code, headless Chromium, full click sequence
(open dropdown → pick type 4 `أرض صناعية` (0 listings) → بحث):

```
URL: /properties?property_type_id=4&sort=newest
errors: none
MAIN TEXT ends with:
  لا توجد نتائج مطابقة
  جرّب توسيع نطاق البحث أو إزالة بعض التصفية.
```

The API answers `200` with `meta.total: 0` for an empty type and
`Listings.jsx:101-106` renders the Arabic empty state. Direct URLs with an
empty `property_type_id` also land there. No other component navigates with
type params (grep: only `FilterBar`/`Listings` use search params).

**Not verified:** what the owner actually saw. Likely a stale tab (vite
config change this session restarted the dev server; an old tab's lazy chunk
fetch fails into `ErrorBoundary`). With fix #3 the scenario is unreachable
through the UI anyway. **Owner action:** hard-refresh and re-run that click.

---

## Open from the smoke checklist (unreported = unverified)

The owner reported only failures; the remaining checklist items stand until
they confirm: lazy-route navigation, pagination windowing, 422 field-error
focus, keyboard pass on the type filter at 320px, `<main>` focus ring after
route change, RTL/language toggle on detail + forms.

## Evidence index

- `backend/storage/logs/laravel.log` lines 86152/86440/86728 — the 500s
- `php artisan migrate:status` — Pending → Ran
- `php artisan test --compact` → `passed, tests: 169, assertions: 555`
- `npm run build` → `✓ built in 459ms`
- Browser scripts (temp, `/tmp/opencode/`): `repro-filter.mjs`,
  `verify-fixes.mjs` → `ALL CHECKS PASS`

## Header: logo and toggles follow the language direction

`Header.jsx` forced `dir="rtl"` on the header row so the logo stayed at the
right edge and the toggles at the left in *both* languages. The owner wanted the
opposite: the logo and toggles swap sides with the language, while the nav
labels translate in place.

Removed the hardcoded `dir="rtl"`; the row now inherits the page direction that
`i18n.jsx:409` already sets (`rtl` for Arabic, `ltr` for English).

Verified at 1440px:

| | logo x | nav first → last | toggle x |
|---|---|---|---|
| Arabic | 995 (right) | 778 → 454 (RTL) | 208 (left) |
| English | 160 (left) | 653 → 954 (LTR) | 1136 (right) |

Nav labels still translate in place (`الرئيسية…اتصل بنا` ↔ `Home…Contact us`) on
both the desktop nav and the mobile menu. Reading order follows the language in
both. `npm run build` passes.

### Correction: logo and toggles fixed, nav follows the language

The previous entry had it backwards. The owner wants the logo and the toggles
**fixed** in both languages (logo right, toggles left) and only the **nav tabs**
to follow the language.

Restored `dir="rtl"` on the header row (pins logo + toggles) and gave the `<nav>`
its own `dir={lang === 'ar' ? 'rtl' : 'ltr'}` so the tabs read right-to-left in
Arabic and left-to-right in English.

Verified at 1440px:

| | logo right edge | toggle left | nav dir | nav order |
|---|---|---|---|---|
| Arabic | 1280 | 208 | rtl | الرئيسية → اتصل بنا |
| English | 1280 | 208 | ltr | Home → Contact us |

Logo and toggles are pixel-identical in both languages; only the nav moves.
Labels translate in place on desktop and mobile. `npm run build` passes.

Note: the logo's *left* edge still differs (995 vs 875) because the English site
name is 120px longer. Its right edge — the pinned one — is identical.
