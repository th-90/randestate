# Handoff — assistant → next engineer / project owner

**Task:** Build the randestate Arabic (RTL) real-estate platform at `/home/admin/AGY/randestate` — Laravel 13 + Filament 5.9 backend with a read-only public JSON API (except four lead POSTs), and a React/Vite/TypeScript/Tailwind frontend — with feature parity to the reference project `/home/admin/AGY/rand-realestate`.
**State:** `partial` — backend and frontend are built, tested, and verified end-to-end on SQLite. The MySQL deployment steps are blocked on database access (see *Not done*).

---

## Changed

### Backend — API & application core

| File | Change |
|---|---|
| `backend/bootstrap/app.php` | API error normalization: stable JSON envelopes for 404/429/500, no internals leaked even with `APP_DEBUG=true`, `Retry-After` on 429, `ValidationException` shape preserved, `trustProxies` driven by `TRUSTED_PROXIES` env (default: trust none). Messages are Arabic. |
| `backend/routes/api.php` | 11 public routes (see *Verified*). `properties/featured` is declared before `properties/{property}` — the `featured` slug is reserved. |
| `backend/app/Http/Controllers/Api/` | `PropertyController` (index/featured/show with filters, sorts, pagination, view counting), `LocationController` (governorates with nested directorates, directorates, property-types), `SiteSettingController` (flat settings map), `LeadController` (4 lead POSTs, Arabic success messages, idempotent newsletter). |
| `backend/app/Http/Requests/` | 4 FormRequests. `StorePropertyRequestRequest` has the `after()` hook rejecting inverted price/size ranges (Arabic message) and the `decimal(12,2)` ceiling `max:9999999999.99`. |
| `backend/app/Http/Resources/` | 4 Eloquent resources. `PropertyResource` returns image URLs (`image_url` + `galleryUrls()` with cover fallback). |
| `backend/app/Models/` | 10 models. `User` implements `FilamentUser` with `canAccessPanel()` gated on `(bool) is_admin`; `is_admin` is deliberately **not** fillable (privilege-escalation guard). `Property` slug hook reserves the `featured` slug (`app/Models/Property.php:40-46`). |
| `backend/app/Providers/AppServiceProvider.php` | `RateLimiter::for('leads', Limit::perHour(10)->by($request->ip()))` — shared by all four lead POSTs **and** the newsletter. |

### Backend — Filament admin

| File | Change |
|---|---|
| `backend/app/Providers/Filament/AdminPanelProvider.php` | Admin panel at `/admin`, Arabic locale, `is_admin` gate. |
| `backend/app/Filament/Resources/` | 8 resources: Properties (with cover-photo `FileUpload`, `maxValue` guards on price/size/bedrooms/bathrooms), Governorates, Directorates, PropertyTypes, Contacts, Newsletters, Entrustments, PropertyRequests, SiteSettings. |

### Backend — data layer

| File | Change |
|---|---|
| `backend/database/migrations/` | 11 migrations: users (+`is_admin`), cache, jobs, governorates, directorates, property_types, properties, contacts, newsletters, entrustments, property_requests, site_settings. |
| `backend/database/factories/` | 10 factories. `PropertyTypeFactory` uses `fake()->unique()->word()` (the `unique()` call must stay inside the closure). `UserFactory` has an `admin()` state using `forceFill`. |
| `backend/database/seeders/` | `DatabaseSeeder` orchestrates: `GovernorateSeeder` (12 governorates + a deliberately minimal starter set of directorates — the panel is the source of truth), `PropertyTypeSeeder` (7 types), `SiteSettingSeeder` (5 settings), `AdminUserSeeder` (admin@example.com / `password` — **set `ADMIN_PASSWORD` before deploying**). All idempotent. |
| `backend/lang/ar/validation.php` | Arabic validation messages for every rule the API uses, plus an `attributes` map (field-name → Arabic label). Self-contained — no `laravel-lang` dependency (backend AGENTS.md forbids dependency changes without approval). |

### Frontend

| File | Change |
|---|---|
| `frontend/src/lib/api.ts` | Typed client. **`unwrap()` strips Laravel's `{data: [...]}` envelope** on collection endpoints — the client must never type those as bare arrays. `ApiError` carries `status` + `errors`. |
| `frontend/src/lib/queries.ts` | React Query hooks; query keys are distinct per resource (`['property', slug]` vs `['properties', 'featured-list']` — no shadowing). |
| `frontend/src/lib/format.ts` | `Intl.NumberFormat('ar-JO')`. Units (`د.أ`, `م²`) are exported separately and rendered **outside** the `.num` LTR isolate (bidi correctness). |
| `frontend/src/lib/usePageTitle.ts` | Per-route `document.title` (WCAG 2.4.2). |
| `frontend/src/components/` | Header (RTL nav, mobile menu with stable `aria-controls`), Footer (site-settings-driven, newsletter via the shared submit hook), PropertyCard, Pagination (RTL arrows, `flex-wrap`), FilterBar (cascading governorate→directorate, URL-synced draft), Gallery (plain buttons + `aria-current`, no broken tab roles), LeadForm (shared `useLeadSubmit` hook: maps 422 `{errors}` onto fields, **focuses the first invalid field**, `Field` injects `aria-invalid`/`aria-describedby`, `SuccessBanner` moves focus). |
| `frontend/src/pages/` | Home (hero + featured), Listings (URL search params are the single source of truth; `apply()` drops only `page=1`, never a filter equal to `1`; page-out-of-range clamp; `isFetching` indicator), PropertyDetail (gallery, details, sticky sidebar, sr-only `h1`), Contact, Entrust, PropertyRequest (all with `required` attributes + `noValidate`). |
| `frontend/src/App.tsx` | Error boundary (a render crash can never blank the app), skip link, `RouteFocus` moves focus to `<main>` on route change. |
| `frontend/src/index.css` | Tailwind v4 CSS-first: brand/sand tokens, RTL base, `scroll-padding-top` for the sticky header, `.input` border `stone-500` (3:1 contrast), placeholders `stone-500`, no `focus:outline-none`. |
| `frontend/vite.config.ts` | Dev proxy `/api`, `/storage`, `/up` → `http://127.0.0.1:8000` (same-origin; no CORS config needed in dev). |
| `frontend/.gitignore` | node_modules, dist, env files. |

### Audits (all in `audits/`)

| File | Change |
|---|---|
| `audits/2026-10-05-api-designer-public-api-contract.md` | Independent API contract review (envelope table, 422 shape, pagination). |
| `audits/2026-10-05-frontend-engineer-review.md` | Architecture review — found the critical `{data}` unwrap bug and the `apply()` value-`1` bug. |
| `audits/2026-10-05-accessibility-specialist-frontend.md` | WCAG 2.2 AA audit — 17 findings, all High/Medium/Low now fixed except the browser-only checks. |
| `audits/2026-10-05-handoff-*.md` | Three department handoffs (api-designer→backend, frontend-engineer→backend, accessibility→frontend). |

---

## Verified

```
$ cd backend && php artisan test --compact
{"tool":"phpunit","result":"passed","tests":75,"passed":75,"assertions":219,"duration_ms":2030}

$ vendor/bin/pint --dirty --format agent
{"tool":"pint","result":"passed"}

$ cd frontend && npx tsc --noEmit
TSC-OK

$ npm run build
dist/index.html                   0.66 kB │ gzip:   0.41 kB
dist/assets/index-SrNlE0C6.css   27.16 kB │ gzip:   5.67 kB
dist/assets/index-D-jOzPnp.js   342.30 kB │ gzip: 103.68 kB
✓ built in 554ms
```

End-to-end (throwaway SQLite DB, `php artisan serve` + Vite dev, curled through the Vite proxy):

```
$ curl /api/governorates
{"data":[{"id":4,"name_ar":"إربد","name_en":"Irbid","directorates":[...]}, ...]}

$ curl -X POST /api/contacts -d '{"email":"bad"}'
{"message":"حقل الاسم الأول مطلوب. (and 4 more errors)","errors":{"first_name":["حقل الاسم الأول مطلوب."],...}}

$ curl -X POST /api/property-requests -d '{"min_price":500000,"max_price":100000,...}'
{"message":"يجب أن تكون قيمة السعر الأقصى أكبر من أو تساوي قيمة السعر الأدنى.","errors":{"max_price":[...]}}

$ curl /api/properties/nope
{"message":"غير موجود."}

$ curl -X POST /api/newsletter -d '{"email":"e2e@example.com"}'
{"message":"تم الاشتراك بنجاح."}
```

Seeder counts (fresh migrate + seed): 12 governorates, 7 property types, 5 site settings, 1 admin user.

Slug reservation verified live: a property titled "Featured" gets slug `featured-1`; `/api/properties/featured` still serves the featured list; `/api/properties/featured-1` serves the detail page.

API surface (`php artisan route:list --path=api`): `GET /api/properties`, `GET /api/properties/featured`, `GET /api/properties/{property}`, `GET /api/governorates`, `GET /api/directorates`, `GET /api/property-types`, `GET /api/site-settings`, `POST /api/contacts`, `POST /api/newsletter`, `POST /api/entrustments`, `POST /api/property-requests`.

---

## Not done / do not redo

**Deliberately not done:**
- **MySQL deployment steps** — `php artisan migrate --seed`, `php artisan storage:link`, and a live admin-panel smoke test against MySQL. Blocked: the MySQL service is unavailable in this environment (inactive service, permission-denied `/var/lib/mysql`, sudo needs a password). Everything is verified on SQLite; the schema is MySQL-compatible (the `decimal(12,2)` ceiling exists precisely because SQLite would silently accept an overflowing value).
- **No git commit** — the repo is initialized (`git init` at the project root) with everything untracked. Committing requires the user's go-ahead.
- **Browser/AT accessibility pass** — the a11y audit's keyboard walkthrough, NVDA/VoiceOver pass, 320px reflow, 200% zoom, forced-colors, and text-spacing checks were never run: no browser exists in this environment. The `.num` bidi fix is UAX#9 reasoning, not a rendered check. Do not treat the audit's absence of a scanner as a clean scan.
- **CORS config** — not published. The Vite proxy makes everything same-origin in dev. Only needed if the API is served cross-origin in production (then publish `config/cors.php` and expose `Retry-After`).
- **`TRUSTED_PROXIES`** — defaults to trusting nothing. Set it (comma-separated IPs/CIDRs, or `*`) when deploying behind a load balancer, or every visitor shares one rate-limit bucket.
- **Directorates starter set** — the seeder ships a minimal set of directorates for the 12 governorates. The admin panel is the source of truth; seeding the full administrative list was a deliberate non-goal.
- **Admin password** — `AdminUserSeeder` creates `admin@example.com` with the default password `password` and prints a warning. Set `ADMIN_PASSWORD` before any deployment.

**Do not redo:**
- **The `{data: [...]}` envelope is correct** — Laravel wraps every `Resource::collection()` in `data`. The client unwraps it in `api.ts`. Do not "fix" the backend to return bare arrays; the api-designer review documented this shape.
- **RTL chevron directions are correct** — pagination and gallery use `ChevronRight` for previous / `ChevronLeft` for next under `dir="rtl"`. Don't "fix" them.
- **`is_admin` is not fillable** — that is the privilege-escalation guard. Assign it only via `forceFill` (seeder, factory state).
- **Sorts are `[column, direction]` pairs** — Laravel does not strip a leading `-` from `orderBy('-price')`; the old string form emitted `order by "-price" asc`. The `->orderBy('id')` tiebreaker is required for stable pagination.
- **Tests assert error keys, not message text** — the Arabic messages can be reworded freely without breaking the suite.
- **Pint touched `bootstrap/cache/packages.php` and `services.php`** — generated files, gitignored, harmless.
- **The `featured` slug is reserved** — a property titled "Featured" becomes `featured-1`. Don't remove the guard without also constraining the route.

**Open questions for the next engineer / project owner:**
- **Rate-limit budget**: all four lead endpoints *and* the footer newsletter share one `10/hour/IP` bucket. Is that intentional for the newsletter? If not, give the newsletter its own bucket in `AppServiceProvider.php`.
- **Deployment target**: Laravel Cloud / VPS / shared hosting? It decides CORS, `TRUSTED_PROXIES`, `storage:link`, and the admin panel's HTTPS termination.
- **Git**: make the first commit? (Needs explicit approval.)
- **MySQL**: when access is available, run `migrate --seed`, `storage:link`, and smoke-test the admin panel.

---

## Evidence

- Test suite: `backend/tests/Feature/` — `PropertyApiTest`, `LocationApiTest`, `LeadApiTest`, `SiteSettingApiTest`, `PropertyRequestValidationTest`, `AdminPanelAccessTest`, `ApiErrorContractTest`, `SeedersTest` (75 tests / 219 assertions).
- Contract review: `audits/2026-10-05-api-designer-public-api-contract.md` (envelope table at lines 258–266).
- Frontend review: `audits/2026-10-05-frontend-engineer-review.md` (critical findings 1 and 2, now fixed).
- Accessibility audit: `audits/2026-10-05-accessibility-specialist-frontend.md` (17 findings; the "Not verified" section lists what a real browser pass still owes).
- All E2E outputs quoted in *Verified* were produced live in this session against a throwaway SQLite DB (`/tmp/randestate-e2e.sqlite`, since removed) with `php artisan serve` and the Vite dev server.