# Handoff — assistant → frontend-engineer

**Task:** Admin dashboard table usability (delete button next to edit, no horizontal scroll, checkbox gutters, user-friendly sidebar labels) plus the structured-location lead forms, DLS location display, and filter-availability work completed earlier in the same session — all user directives on the randestate project.
**State:** `done` — code complete, all suites green, frontend build clean; only browser-visual verification remains and no browser exists in this environment.

## Changed

### Admin tables (this session's focus)

| File | Change |
|---|---|
| `backend/app/Filament/Concerns/TranslatedModelLabels.php:17-34` | **Root-cause fix for the sidebar labels.** `labelKey()` now strips the `Resource` suffix before snaking (`PropertyRequestResource` → `property_request`). Previously the full class basename was snaked (`property_resource`), which matched no lang key, so every nav/model label rendered the raw key `admin.nav_items.property_resource` — identical in both languages. This also fixed page titles/breadcrumbs (model labels), which had the same bug. |
| `backend/lang/en/admin.php:21-47` | Friendlier wording: `nav_items.entrustment` → "Land offers", `nav_items.contact` → "Messages", `nav_items.newsletter` → "Subscribers"; matching `models` keys (`land offer`/`land offers`, `message`/`messages`). |
| `backend/lang/ar/admin.php:22-48` | Same rewording in Arabic: عروض الأراضي / رسائل التواصل / مشتركو النشرة; models عرض أرض / رسالة / مشترك. |
| `backend/resources/views/filament/panels/admin-chrome.blade.php:476-482` | Checkbox gutter fix. The density CSS zeroes `.fi-ta-cell { padding: 0 }` and re-pads only text/image/actions wrappers; the selection cell has none, so tick boxes sat flush against the table edge. Added `.fi-ta-selection-cell, .fi-ta-group-selection-cell { padding: 0.5rem 1rem }` — same 16px gutters as text cells. |
| `backend/app/Filament/Resources/Properties/Tables/PropertiesTable.php:36` | Title `limit(40)` → `limit(25)` — the widest column; the table is already full-width (panel sets no `maxContentWidth`, `.fi-main-ctn` is `min-w-0 flex-1`), so overflow was column content width. |
| `backend/app/Filament/Resources/Properties/Tables/PropertiesTable.php:107` | `DeleteAction::make()` added next to `EditAction::make()` (import at line 9). Confirmation modal is on by default (verified in `vendor/filament/actions/src/DeleteAction.php:37`). |
| `backend/app/Filament/Resources/Directorates/Tables/DirectoratesTable.php:30` | `DeleteAction::make()` next to Edit (import line 6). |
| `backend/app/Filament/Resources/Governorates/Tables/GovernoratesTable.php:27` | `DeleteAction::make()` next to Edit (import line 6). |
| `backend/app/Filament/Resources/PropertyTypes/Tables/PropertyTypesTable.php:30` | `DeleteAction::make()` next to Edit (import line 6). |
| `backend/app/Filament/Resources/SiteSettings/Tables/SiteSettingsTable.php:33` | `DeleteAction::make()` next to Edit (import line 6). |
| `backend/app/Filament/Resources/Entrustments/Tables/EntrustmentsTable.php:17-33` | Combined `full_name` column (`getStateUsing`, `searchable(['first_name','last_name'])`); Phone/Details/Received hidden by default (`toggleable(isToggledHiddenByDefault: true)`) → 7 visible columns. |
| `backend/app/Filament/Resources/PropertyRequests/Tables/PropertyRequestsTable.php:17-33` | Combined `full_name`; Phone/Area from/Area to/Message/Received hidden by default → 7 visible columns. |
| `backend/app/Filament/Resources/Contacts/Tables/ContactsTable.php:17-25` | Combined `full_name`; Phone/Received hidden by default → 4 visible columns. |
| `backend/tests/Feature/AdminListPagesTest.php:36-46` | Path list extended from 5 to all 9 list pages (added directorates, governorates, property-types, site-settings) so every table config — including the new delete actions and combined-name columns — is exercised and returns 200. |

### Structured-location lead forms (earlier in session, done + verified)

| File | Change |
|---|---|
| `backend/database/migrations/2026_10_08_134844_add_structured_location_to_entrustments_table.php` | Nullable FK `governorate_id`/`directorate_id` (`nullOnDelete`); `entrustments.location` relaxed to nullable. Applied to MySQL dev DB. |
| `backend/database/migrations/2026_10_08_134845_add_structured_location_to_property_requests_table.php` | Same columns, both nullable. Applied. |
| `backend/app/Http/Requests/StoreEntrustmentRequest.php:23,38-65` | `governorate_id` required; `after()` cross-field check that directorate belongs to governorate → `api.directorate_mismatch`. |
| `backend/app/Http/Requests/StorePropertyRequestRequest.php:23,44-57` | Both nullable; same `after()` check. |
| `backend/lang/en/api.php:32` + `backend/lang/ar/api.php:32` | `directorate_mismatch` message. |
| `backend/app/Models/Entrustment.php` + `backend/app/Models/PropertyRequest.php` | Fillable + `governorate()`/`directorate()` relations. |
| `backend/app/Filament/Resources/Entrustments/Tables/EntrustmentsTable.php` + `PropertyRequests/Tables/PropertyRequestsTable.php` | Show `governorate.name_ar`/`directorate.name_ar` columns. |
| `frontend/src/pages/Entrust.tsx:29,142-146` + `frontend/src/pages/PropertyRequest.tsx` | Cascading governorate→directorate selects (directorate disabled until governorate chosen, resets on change). |
| `frontend/src/lib/i18n.tsx:73-74,154-155,256-257` | `label.governorate`/`label.directorate`/`form.chooseGovernorate`/`form.chooseDirectorate` keys, EN + AR. |

### DLS display + filter availability (earlier in session, done + verified)

| File | Change |
|---|---|
| `backend/app/Http/Resources/PropertyResource.php:33` | `dls_district` added to API response. |
| `backend/app/Http/Controllers/Api/LocationController.php:19-26,38-39` | `?available=1` on `governorates()`/`directorates()` → `whereHas('properties', fn ($q) => $q->published())`. |
| `frontend/src/lib/api.ts:43,169-175` + `frontend/src/lib/queries.ts:8-9,37-48` | `available` flag threaded through API + query keys. |
| `frontend/src/components/FilterBar.tsx:35` | `useDirectorates(draft.governorate_id, true)` — availability filter is properties-page only (lead forms pass nothing → full list, user-confirmed). |
| `frontend/src/components/PropertyCard.tsx` + `frontend/src/pages/PropertyDetail.tsx` | Location chain governorate → directorate → dls_district → village → basin → neighborhood, consecutive-duplicate collapse. |
| `backend/tests/Feature/LocationApiTest.php:50-64` | 2 new tests: available lists exclude locations without published properties. |

## Verified

```
$ php artisan test --compact
{"result":"passed","tests":112,"passed":112,"assertions":385}

$ vendor/bin/pint --dirty --format agent
{"result":"passed"}

$ php artisan tinker --execute '...getNavigationLabel()/getModelLabel()/getPluralModelLabel() for all 9 resources...'
AR locale: nav [العقارات] [رسائل التواصل] [عروض الأراضي] [مشتركو النشرة] ... — no raw keys
EN locale (app()->setLocale("en")): nav [Properties] [Messages] [Land offers] [Subscribers] ...

$ npm run build   (frontend/)
✓ built in 913ms   (sourcemap warning is a pre-existing Tailwind/Vite plugin notice, not an error)

$ php artisan route:list --path=admin
admin/contacts, directorates, entrustments, governorates, locale, login, logout,
newsletters, properties, property-requests, property-types, site-settings
```

Earlier in the session (before this handoff's final edits): 110/110 → 112/112 test milestones, live curl checks of `/api/governorates?available=1` (عجلون excluded) and `dls_district` in property responses.

## Not done / do not redo

**Deliberately not done:**
- **Browser-visual verification of the admin tables** — no browser in this environment. Needs a human/QA pass: checkbox gutters, Properties table fitting without horizontal scroll, delete button placement, sidebar labels in both locales (toggle EN/AR).
- **Per-row delete on the 4 list-only resources** (Contacts, Entrustments, Newsletters, PropertyRequests) — they have no edit page, so no edit button exists; bulk delete (checkbox → delete) only. User asked for delete "next to the edit button"; offered, not requested.
- **Lead forms keep the FULL governorate/directorate list** — user confirmed the availability filter is properties-page only ("thats fine, this is for properties page not entrust and request").
- **Admin property form leaves `directorate_id` NULL** — DLS districts are a different system; directorate filtering will match few/no admin-created properties. Flagged to user; design decision, not a bug.
- **Public site body `dir` flip** left as-is (deliberate; admin is pinned LTR).

**Do not redo:**
- **The trait key shape:** `TranslatedModelLabels` keys are snake class basenames **without** the `Resource` suffix (`property`, `contact`, …). A new resource's lang keys must follow that shape or the sidebar shows raw keys again. The `admin.nav_items.property_resource` raw-key display was the bug, not a missing translation.
- **The `.fi-ta-cell { padding: 0 }` density CSS** — any future cell type without a text/image/actions wrapper needs explicit padding; `.fi-ta-selection-cell` is the pattern to copy.
- **Tests cannot touch the MySQL dev DB** — `phpunit.xml` uses SQLite in-memory. The user's test property "اراضي" (id 25) vanished mid-session because the user deleted it in admin, not because of tooling.
- **Admin table column labels are hardcoded English** (existing convention) — do not i18n them.
- **`html[lang="ar"]` is the only locale signal in admin styles** — `html[dir="rtl"]` rules are dead; the direction pin lives in `backend/lang/vendor/filament-panels/ar/layout.php`.
- **`available=1` is properties-page only by design** — do not apply it to lead forms.

**Open questions for frontend-engineer:**
- Does the Properties table fit without horizontal scroll at the user's screen width after `limit(25)`? If not, next lever is hiding Type or Governorate behind the column toggle.
- Do the row checkboxes now sit with proper gutters in all tables?
- Do the sidebar labels render correctly in both languages after the trait fix (hard refresh — blade CSS is inline, picked up per request)?

## Evidence

- `vendor/filament/actions/src/DeleteAction.php:37` — `$this->requiresConfirmation();` (delete modal on by default).
- `vendor/filament/filament/resources/css/components/layout.css:51-53` — `.fi-main-ctn { @apply min-w-0 flex-1 flex-col; }` (no max-width; content is full-width).
- `vendor/filament/tables/resources/css/table.css:1-2` — `.fi-ta-table { @apply w-full table-auto ... }` (overflow = column content width, hence the Title limit cut).
- `vendor/filament/tables/resources/views/index.blade.php:1709,2361` — `<td class="fi-ta-cell fi-ta-selection-cell">` (the class the padding rule targets).
- `vendor/filament/support/resources/css/components/input/checkbox.css:1-2` — checkbox input has no margins; flush look was purely the zeroed cell padding.
- `backend/app/Filament/Resources/Properties/Tables/PropertiesTable.php:105-108` — `recordActions([EditAction::make(), DeleteAction::make()])`.