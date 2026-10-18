# Rand Estate — Project Status Report

**Date:** 2026-10-10
**Author:** assistant (compiled from audits/, handoffs, and this session's verified work)
**Project:** `/home/admin/AGY/randestate` — bilingual (AR/EN) Jordanian real-estate platform

---

## 1. Project overview

| Layer | Stack |
|---|---|
| Backend | Laravel 13, Filament 5.9 admin panel, MySQL (dev: `randestate` DB on 127.0.0.1) |
| Frontend | React 19, Vite 8, TypeScript strict, Tailwind v4, react-router 7, TanStack Query 5 |
| API | Read-only public catalogue + 4 lead-capture POSTs; admin mutations are Filament-only |
| Deployment target | Laravel Cloud (env not yet configured — see §5) |

**Live data:** 48 published properties (12 from the original seed, 36 from `PaginationTestSeeder`), 1 admin user.

---

## 2. What has been done — timeline

### 2026-10-05 — Initial build + independent reviews
- Full platform built: Laravel backend (10 models, 4 API controllers, 4 FormRequests, 4 Eloquent resources, error-normalized API with Arabic messages, `throttle:leads` 10/hr), React frontend (6 pages, gallery, lead forms, filter bar).
- `api-designer` contract review (`audits/2026-10-05-api-designer-public-api-contract.md`) — contract verified against the live kernel.
- `frontend-engineer` review (`audits/2026-10-05-frontend-engineer-review.md`) — found and drove fixes for a critical `{data: …}` unwrap bug (blanked 4 of 6 pages), a filter `value === 1` drop bug, and English error messages under Arabic labels.
- `accessibility-specialist` review (`audits/2026-10-05-accessibility-specialist-frontend.md`).

### 2026-10-07 — Dark mode, responsive, full EN/AR language toggle
- Dark-mode contrast fixes (`audits/2026-10-07-accessibility-specialist-dark-mode-contrast.md`), responsive audit + fixes (`audits/2026-10-07-frontend-engineer-responsive-audit.md`).
- **Language toggle, full stack:** `frontend/src/lib/i18n.tsx` (129 keys × ar/en, `useSyncExternalStore`, `localStorage` persistence, `Accept-Language` header on every request); backend `SetApiLocaleFromAcceptLanguage` middleware + `lang/ar|en/api.php`; locale-aware formatters (`ar-JO`/`en-US`, `د.أ`/`JOD`, `م²`/`m²`); RTL/LTR mirroring for chevrons, skip-link, `dir` attribute.
- DLS translation engine (`App\Support\DlsName`) + stored `_en` columns + search; photo `maxFiles(15)` + gallery cover; detail tiles order.

### 2026-10-08 — Admin shell + dashboard restyle
- Admin panel pinned to LTR even in Arabic (`lang/vendor/filament-panels/ar/layout.php` namespace override).
- Dashboard restyled to the BootstrapMade ModernAdmin spec (`audits/2026-10-08-ux-designer-dashboard-restyle-spec.md`): token block, navy sidebar, stat-card tints, welcome band.

### 2026-10-10 — Listings filter iteration + security audit + remediation
**Filter UI (this session's earlier work):**
- Bedrooms/bathrooms removed from the admin form + orphaned lang keys.
- `FilterBar` overhaul: search full-width on top; dual-thumb `RangeSlider` (typeable boxes) for price/area; `TypeMultiSelect` checkbox dropdown next to sort; search/reset on their own centered row; equal `w-44` buttons; `col-span-full` tablet fix.
- **Dynamic slider bounds:** `GET /api/filters/meta` returns max price/size over published properties; `useFilterMeta()` with fallbacks.
- **Multi-type filtering:** `property_type_id` API contract is now `number[]` (`whereIn`), legacy scalar normalized; frontend parses `searchParams.getAll(...)`.
- **Pagination:** `PaginationTestSeeder` (36 deterministic listings, idempotent, not in `DatabaseSeeder`); scroll-to-section on page change (`scroll-mt-24` under the sticky header).
- **Dunam display:** `formatArea()` ≥ 1000 m² renders as dunam (1 dunam = 1000 m²); data/API/admin stay in m².

**Security audit + remediation — see §4.**

---

## 3. Current verified state

| Check | Result | How |
|---|---|---|
| Backend tests | **129/129 passing, 444 assertions** | `php artisan test --compact` |
| Code style | Pint clean | `vendor/bin/pint --dirty --format agent` |
| Frontend build | Clean, **no sourcemaps** in `dist/assets/` | `npm run build` |
| Live admin password | Rotated; `password` no longer works | `Hash::check` before/after |
| Live DB | 48 published properties, 1 admin | MySQL query |
| API contract | 11 GET + 5 POST routes, error envelopes, locale-aware | `routes/api.php` + suite |

**Environment invariants:** no browser (visual verification impossible — flagged wherever relevant), no git (zero commits), no composer/npm installs.

---

## 4. Security audit + remediation

Audit: `audits/2026-10-10-security-expert-web-audit.md` (read-only, every claim file:line-cited). Plan: `audits/2026-10-10-security-remediation-plan.md`.

### Fixed and verified (all code-level findings)

| # | Sev | Finding | Fix |
|---|---|---|---|
| 1 | High | Default admin credentials (`password` fallback) — **was live** | Seeder throws without `ADMIN_PASSWORD`; live password rotated; dev `.env` holds a generated value |
| 2 | High | Post-auth RCE via image upload (MIME-only validation, client extension kept) | `App\Support\ImageUpload`: explicit raster allow-list + extension derived from content-sniffed MIME; both `FileUpload` fields hardened |
| 5 | Low | SVG stored XSS (via `image/*`) | Closed by the same raster allow-list |
| 6 | Low | `views_count` incremented on unauthenticated `GET` | New `POST /api/properties/{property}/view`; frontend reports once per slug per session (module-level `Set` dedupe, StrictMode-safe) |
| 7 | Low | CORS wildcard default | Published `config/cors.php`; `allowed_origins` env-driven (`CORS_ALLOWED_ORIGINS`, default empty = same-origin only) |
| 9 | Info | `/api/site-settings` returned every key | Explicit `PUBLIC_KEYS` allow-list |
| 10 | Info | Production build shipped sourcemaps | `sourcemap: false`; verified zero `.map` files |

**New tests added:** `ImageUploadTest` (2), view-count POST (2), site-settings allow-list (1) → 126 → 129.

### Checked clean by the audit (with citations)
Property IDOR/`is_published`, sort allow-list + search SQL injection, mass assignment (`is_admin` not fillable), lead PII exposure (none — write-only endpoints), frontend XSS (`dangerouslySetInnerHTML`/`innerHTML`/`eval` — none), SSRF (none), API error leakage (suppressed even with debug on), Filament login brute-force (5 attempts), admin CSRF + `is_admin` gate, secrets not committed (zero git history).

---

## 5. Before deployment — REQUIRED checklist

These are the only remaining security items. All are **Laravel Cloud environment settings, no code**. The seeder now **fails closed** without `ADMIN_PASSWORD`, so deployment without these will break seeding — by design.

| # | Item | Value | Why |
|---|---|---|---|
| 1 | `APP_ENV` | `production` | Dev value `local` must not ship |
| 2 | `APP_DEBUG` | `false` | Stack traces on web routes otherwise (API is protected regardless) |
| 3 | `SESSION_SECURE_COOKIE` | `true` | Admin session cookie HTTPS-only |
| 4 | `TRUSTED_PROXIES` | Laravel Cloud's proxy CIDRs — **never `'*'`** | Without it, `throttle:leads` (10/hr/IP) collapses to one site-wide bucket behind the load balancer; with `'*'`, clients spoof `X-Forwarded-For` |
| 5 | `ADMIN_PASSWORD` | Strong unique value | Seeder throws without it; do not reuse the dev value |
| 6 | `ADMIN_EMAIL` | (optional) | Defaults to `admin@example.com` |
| 7 | `CORS_ALLOWED_ORIGINS` | Frontend origin **only if** the frontend is served from a different domain than the API | Empty = same-origin only (current topology) |
| 8 | Rotate DB password + `APP_KEY` | New values | **Only if** the working `.env` (which holds live values) was ever copied off the host — it is not committed |
| 9 | `php artisan storage:link` | Run on the server | Uploads live in `storage/app/public`, served via the `/storage` symlink |
| 10 | Verify `$request->ip()` | Resolves to the client, not the LB | After deploy, confirm the rate limiter keys on real IPs |

**Post-deploy verification:** `php artisan config:show app.debug`, `config:show session.secure`, `config:show trustedproxies`; log in to `/admin` with the new password; upload a JPEG and an SVG through the property form (JPEG accepted, SVG rejected).

---

## 6. Known limitations / not verified

- **No browser in this environment** — all UI work is verified by build + tests + code reasoning, never visually. The admin restyle and filter layout need a human eyeball.
- **Findings #2's execution path** (PHP execution under `/storage`) depends on the platform's nginx config, which is not in the repo — the code-level defect is fixed regardless; the operator should still confirm the web server never executes PHP under `/storage`.
- **`PaginationTestSeeder` is not in `DatabaseSeeder`** — the 36 test listings are live data. Delete by slug prefix `pagination-test-%` when no longer wanted.
- **Deployment topology undecided** (per `vite.config.ts` comment) — same-origin assumption holds today; if frontend and API split domains, `CORS_ALLOWED_ORIGINS` becomes required.
- **Dependency CVEs** (`composer.lock` / `package-lock.json`) were out of scope for the audit.

---

## 7. Suggested next steps

1. **Operator:** complete §5 before any deployment (closes the two remaining Mediums).
2. **Human:** visual pass over the admin panel and the listings filter UI (sliders, multi-select, pagination scroll).
3. **Optional cleanup:** remove `pagination-test-%` rows; decide whether to fold the pagination seeder into `DatabaseSeeder`.
4. **Optional hardening (later):** key `throttle:leads` on IP + coarse fingerprint; consider a queued view counter with dedupe if `views_count` ever becomes a product metric.