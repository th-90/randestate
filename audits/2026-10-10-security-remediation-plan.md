# Security Remediation Plan — Rand Estate

**Date:** 2026-10-10
**Source:** `audits/2026-10-10-security-expert-web-audit.md` (findings #1–#10)
**Owner:** assistant (code) + operator (Laravel Cloud env)

---

## Fixed this session (verified)

| # | Severity | Fix | Evidence |
|---|---|---|---|
| 1 | High | `AdminUserSeeder` now **throws** when `ADMIN_PASSWORD` is unset (no fallback). `ADMIN_PASSWORD` added to dev `.env`; **live admin password rotated** — it was literally `password` (verified via `Hash::check` before rotation). | `database/seeders/AdminUserSeeder.php:13-19`; `Hash::check("password", …)` → no; new hash matches env → yes |
| 2 | High | Uploads: explicit raster allow-list (`image/jpeg\|png\|webp\|avif`) replaces `image/*`; stored extension derived from **content-sniffed MIME** via `App\Support\ImageUpload`, never the client filename. | `app/Support/ImageUpload.php`; `PropertyForm.php:167-196`; `tests/Unit/ImageUploadTest.php` (2 tests) |
| 5 | Low | SVG blocked by the same raster allow-list (no `image/svg+xml`). | same as #2 |
| 6 | Low | `views_count` moved off `GET`: new `POST /api/properties/{property}/view`; frontend reports once per slug per session (module-level `Set` dedupe, StrictMode-safe). | `PropertyController.php:112-131`; `routes/api.php:33-34`; `api.ts` `recordView`; `PropertyDetail.tsx` effect; 3 tests |
| 7 | Low | CORS: published `config/cors.php`; `allowed_origins` now env-driven (`CORS_ALLOWED_ORIGINS`, default empty = same-origin only) instead of `['*']`. | `config/cors.php:22-24`; `.env` |
| 9 | Info | `/api/site-settings` returns only an explicit `PUBLIC_KEYS` allow-list. | `SiteSettingController.php:14-24`; 1 new test |
| 10 | Info | `sourcemap: false` in the production build; verified no `.map` files in `dist/assets/`. | `frontend/vite.config.ts:20-25`; build output |

**Test suite:** 129/129 passing (126 + 3 new). Pint clean. Frontend build clean.

**Note for the operator:** the dev `.env` now contains `ADMIN_PASSWORD=5OLgky4DEW6XfkbOmglIsNhV`. Re-running `db:seed` resets the admin password to that value. In Laravel Cloud, set your own `ADMIN_PASSWORD` (and `ADMIN_EMAIL` if not `admin@example.com`).

---

## Remaining — operator actions (Laravel Cloud env, not code)

> **These are now REQUIRED before deployment.** Full checklist with values and
> post-deploy verification: `audits/2026-10-10-project-status-report.md` §5.
> The seeder fails closed without `ADMIN_PASSWORD`, so deployment without these
> breaks seeding — by design.

### #3 Medium — env posture
- Set `APP_ENV=production`, `APP_DEBUG=false` in the Cloud environment (never inherit the working-tree `.env`).
- **Rotate** the DB password and `APP_KEY` if the working `.env` (which holds live values) was ever copied off the host — it is not committed (zero git commits; `.gitignore:3`), so the risk is only at-rest sharing.

### #4 Medium — lead rate limiting collapses behind the proxy
- Set `TRUSTED_PROXIES` to Laravel Cloud's actual proxy CIDRs in every deployed environment; confirm `$request->ip()` resolves to the client. Never use `'*'` (spoofable `X-Forwarded-For`).
- Optional hardening: key `throttle:leads` on `ip` + coarse fingerprint (`AppServiceProvider.php:39-41`).

### #8 Low — session cookie `Secure` flag
- Set `SESSION_SECURE_COOKIE=true` in production (HTTPS-only). Same env block as #3.

---

## Suggested order

1. Operator: #3 + #8 (one env edit) and #4 (one env edit) — no code, closes both Mediums.
2. ~~Assistant: #7, #9, #10 (all small, independent — can batch).~~ Done.
3. ~~Assistant: #6 after the (a)/(b)/(c) decision.~~ Done — option (a).

## Verification

- Code items: `php artisan test` (full suite) + `vendor/bin/pint --dirty --format agent`.
- Env items: operator confirms in Cloud dashboard; `php artisan config:show` for `app.debug`, `session.secure`, `trustedproxies` after deploy.