# Admin defect round 2 — DLS prefill on edit + dead create buttons (assistant)

Date: 2026-10-18
Scope: two owner-reported admin defects, plus the lead-table context fixes
completed earlier the same session.

---

## 1. DLS cascade blank on property edit — FIXED

**Owner report:** a newly created property (id 69, slug `lylbyla`) opens on
edit showing only Cadastral district + plot number + coordinates; governorate,
village, basin and neighbourhood are blank and must be re-selected before save.

**Evidence the data was never the problem:**

- DB row complete: `village_code=382`, `basin_number=1`, `basin='عوجان الشرقي'`,
  `neighborhood='جدول الأحياء'`, `neighborhood_number=0`, `dls_district='اراضي الرصيفه'`.
- `PropertyForm::prefillDls($property)` (PropertyForm.php:473) returns the full
  five-key cascade when called from tinker.

**Root cause:** the five DLS fields relied on `->default(fn (?Property $record) =>
self::prefillDls($record)[…])` (PropertyForm.php:114/127/140/153/165).
Filament only applies a `default()` to a field with **no** state; on edit the
record's attributes *are* the state, and only `dls_district` is a real column —
the other four arrive empty, so `default()` never fires and the selects render
blank. (The earlier `clearBelow` `$old`-guard, PropertyForm.php:516-525, defended
against `afterStateUpdated` wiping children during hydration — real, but it could
not cause this symptom and did not fix it.)

**Fix:** `EditProperty::mutateFormDataBeforeFill()` (EditProperty.php:23-26)
merges `prefillDls($record)` into the fill data, mirroring the existing
`mutateFormDataBeforeSave → resolveDls` hook (EditProperty.php:29) so the round
trip save → reopen is symmetric.

**Regression test:** `DlsImportTest::test_editing_a_property_prefills_the_form_only_dls_fields`
(DlsImportTest.php:328) mounts the real edit page via `Livewire::test` and
asserts all five field states with `assertFormSet`. Built inline (no
`dls:import`) so it stays fast and hermetic — one cascade row, not the 12k-row
bulk import.
Proven to fail without the fix (5 assertions, `dls_governorate: null` vs expected)
and pass with it (7 assertions).

**Browser verification (headless Chromium, `php artisan serve` :8000):**

- `/admin/properties/lylbyla/edit` → server snapshot + hydrated DOM both show
  governorate الزرقاء, district اراضي الرصيفه, village الرصيفه (382),
  basin عوجان الشرقي (1), neighborhood جدول الأحياء (0), plot 53.
- `/admin/properties/land-jubeiha-750/edit` → full cascade likewise.

**Note for future browser work:** Filament v5 field ids contain a literal dot
(`form.dls_governorate`); the CSS selector `#form.dls_governorate` parses as
id `form` + class `dls_governorate` and silently matches nothing. Use
`[id="form.dls_governorate"]`. Livewire strips `wire:snapshot` after hydration —
read it immediately after `load`.

## 2. Dead "New" button top-right on lead tabs — FIXED

**Owner report:** Messages / Subscribers / Land offers / Property requests each
show a top-right submit that 500s (the resources have no create page).

**Root cause:** the four List pages declared an explicit `CreateAction::make()`
in `getHeaderActions()`, bypassing the resource `canCreate()` guard and targeting
a non-existent route.

**Fix:** header actions removed from all four pages (now without
`getHeaderActions`):

- `Contacts/Pages/ListContacts.php`
- `Newsletters/Pages/ListNewsletters.php`
- `Entrustments/Pages/ListEntrustments.php`
- `PropertyRequests/Pages/ListPropertyRequests.php`

Backstop retained: `canCreate(): false` on all four resources (e.g.
`ContactResource.php:29`).

## 3. Lead-table context fixes (same session)

- `created_at` visible by default — `ContactsTable.php:25`,
  `EntrustmentsTable.php:36`, `NewslettersTable.php:17`,
  `PropertyRequestsTable` ("Received"/"Subscribed", all `defaultSort('created_at','desc')`).
- `CreateProperty::getRedirectUrl()` → fresh create form after a save.

## Verification state

- `vendor/bin/pint --dirty` → passed (post-fix).
- `php artisan test --compact` → **170/170** (2026-10-19, after the owner
  restored `tablecodingvillages.xlsx` (moved to
  `backend/storage/app/private/dls/`, default path updated in
  `ImportDlsLocations`) — the 7 previously
  red `dls:import` cases were environmental and are now green).
- Browser: DLS prefill verified on both slugs (above); the four lead lists were
  verified no-create + date-column-visible earlier this session
  (`admin-verify2.mjs`, recorded in `2026-10-18-assistant-admin-smoke-automation.md`).

## Deliberately left undone

- Deploy-time items (destructive lead-table migration order, `TRUSTED_PROXIES`,
  IP-only leads limiter) and Phase 4 perf traces — unchanged queue.
- S5 public smoke checklist items (lazy routes, pagination windowing, 422 focus,
  keyboard pass, focus ring, RTL toggle) — still unreported.
