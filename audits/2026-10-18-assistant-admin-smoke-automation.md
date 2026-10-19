# Admin dashboard smoke — automated pass (assistant)

Date: 2026-10-18
Method: headless Chromium against `php artisan serve` (:8000), logged in as
the seeded admin. For each page: main-navigation HTTP status, all same-origin
responses ≥ 400, `pageerror` and console errors collected. No records were
created or mutated — read-only navigation only.

## Results — all green

| Page | Status | Notes |
|------|--------|-------|
| `/admin` (dashboard) | 200 | h1 لوحة التحكم |
| `/admin/contacts` | 200 | list-only resource (by design) |
| `/admin/directorates` | 200 | |
| `/admin/entrustments` | 200 | list-only; rows from today's 201 smoke posts render |
| `/admin/governorates` | 200 | |
| `/admin/newsletters` | 200 | list-only |
| `/admin/properties` | 200 | 44 rows; row links use slug route key |
| `/admin/property-requests` | 200 | list-only |
| `/admin/property-types` | 200 | |
| `/admin/site-settings` | 200 | per-key edit routes |
| `/admin/properties/create` | 200 | DLS button **جلب الإحداثيات من دائرة الأراضي** present |
| `/admin/properties/land-jubeiha-750/edit` | 200 | slug route key (`getRouteKeyName`) |
| `/admin/site-settings/company_name/edit` | 200 | |

**Zero** console errors, **zero** page errors, **zero** unexpected HTTP ≥ 400
across the whole run.

## Expected 404s (not defects)

- `Contacts`/`Entrustments`/`PropertyRequests`/`Newsletters` have **no
  Create/Edit pages** — list-only inboxes by design.
- Site-settings edits are **per key**: `/admin/site-settings/{key}/edit`
  (`company_name`, `contact_phone`, …). There is no `favicon` key — the admin
  panel favicon comes from `asset('favicon.png')` in `AdminPanelProvider`,
  not site-settings (known branding item from the 10-13 devops audit).

## Left for the manual pass (cannot be judged headlessly)

1. Property create/edit round-trip incl. **image upload** and the **DLS
   coordinates button** on a real plot (live staging-network call).
2. Table interactions: search, column sort, per-status filters, bulk actions
   on `/admin/properties` (44 rows — enough to page).
3. Lead inboxes: open entrustment/request rows and check the **DLS fields
   (district/village/basin/plot)** display the values the forms captured.
4. Publish/unpublish a property and confirm it leaves/enters the public
   listing and the type filter's `available=1` set.
5. Change a site setting (e.g. contact_phone) → confirm the public footer
   updates; restore.
6. Branding: admin favicon (`favicon.png`) vs the new site favicon — still
   the known open item.
