# Security Audit — Rand Estate (web surface)

**Date:** 2026-10-10
**Auditor:** `security-expert`
**Scope:** Admin panel auth, public API, lead forms, secrets/config, frontend XSS, file uploads, error handling, SSRF.
**Method:** Static review of the working tree only. Read-only — nothing edited. Every claim below carries a `path:line` citation or the exact command and its output. Runtime behaviour that depends on the production web server / Laravel Cloud environment is flagged as *unverified* rather than asserted.

## Threat model (established before review)

| | |
|---|---|
| **Entry points** | Anonymous: `GET /api/*` catalogue, `POST /api/{contacts,newsletter,entrustments,property-requests}`. Authenticated admin: `/admin` (Filament panel) — CRUD over listings, locations, settings, and read access to all lead PII; image/file upload. |
| **Actors** | Anonymous internet, authenticated admin (single role, `is_admin`), the operator. |
| **Valuable data** | Lead PII in `contacts`, `newsletters`, `entrustments`, `property_requests` (names, emails, phones, free-text); admin credentials/session; server access (DB creds, `APP_KEY`). |
| **Trust boundaries** | HTTP request → API controllers; HTTP request → Filament (auth + `is_admin` gate); uploaded file → `public` disk → web server. |

The public API is deliberately read-only catalogue + lead capture; admin mutations are Filament-only. That design is reflected in `routes/api.php` and holds up.

---

## Summary

Ranked worst first.

| # | Severity | Finding | Location |
|---|---|---|---|
| 1 | **High** | Default admin credentials — seed falls back to a known password | `backend/database/seeders/AdminUserSeeder.php:13-14,28-29` |
| 2 | **High** | Post-auth RCE: upload keeps the client-supplied extension while validating MIME only, on the public disk | `backend/app/Filament/Resources/Properties/Schemas/PropertyForm.php:167-188` + `vendor/filament/forms/src/Components/BaseFileUpload.php:136-137,261-268` |
| 3 | **Medium** | Production env posture unverified; working-tree `.env` holds live `APP_KEY`/DB password and `APP_DEBUG=true`; session cookie `Secure` unset | `backend/.env:2-4,28`, `backend/config/session.php:172` |
| 4 | **Medium** | Lead rate limiting degenerates to a single site-wide bucket behind a proxy when `TRUSTED_PROXIES` is unset | `backend/bootstrap/app.php:41-46`, `backend/app/Providers/AppServiceProvider.php:39-41` |
| 5 | **Low** | Stored XSS possible via SVG upload (same upload path as #2) | `vendor/filament/forms/src/Components/FileUpload.php:131-134` |
| 6 | **Low** | `views_count` incremented on an unauthenticated `GET` (non-idempotent, inflatable) | `backend/app/Http/Controllers/Api/PropertyController.php:116` |
| 7 | **Low** | CORS defaults to `allowed_origins: ['*']` (no app `config/cors.php`) | framework default; `backend/config/` has no `cors.php` |
| 8 | **Low** | Session cookie `secure` flag unset in the shipped env | `backend/config/session.php:172`, `backend/.env:30-34` |
| 9 | **Info** | `/api/site-settings` returns every setting key with no allow-list | `backend/app/Http/Controllers/Api/SiteSettingController.php:13-14` |
| 10 | **Info** | Production build ships a full sourcemap | `frontend/vite.config.ts:22`, `frontend/dist/assets/index-BHNP6Vi9.js.map` |

**What I checked and found clean** (a "clean" result is only as good as the evidence behind it — citations in the closing section): property IDOR/`is_published`, sort allow-list, SQL injection via `search`, mass assignment, lead-data exposure through API resources, `dangerouslySetInnerHTML`/`innerHTML`/`eval`, SSRF/URL fetching, API error leakage, Filament login brute-force protection, CSRF on the admin panel.

---

## 1. High — Default admin credentials

**Location:** `backend/database/seeders/AdminUserSeeder.php:13-14` and `:28-29`

```php
$email    = env('ADMIN_EMAIL', 'admin@example.com');
$password = env('ADMIN_PASSWORD', 'password');
...
if (! env('ADMIN_PASSWORD')) {
    $this->command?->warn("Seeded admin {$email} with the default password '{$password}'. Set ADMIN_PASSWORD before deploying.");
}
```

**Path:** `DatabaseSeeder` calls `AdminUserSeeder` (`backend/database/seeders/DatabaseSeeder.php:18-24`). If `ADMIN_PASSWORD` is absent at seed time, the admin account is created as `admin@example.com` with the literal password `password`. The only guard is a console *warning* — the seed proceeds and the account is live. `ADMIN_PASSWORD` is absent from the working-tree env (`grep -nE "ADMIN_PASSWORD" backend/.env` → no match; the full file is `backend/.env:1-65`).

**Impact:** Anyone who knows the default (it is in the source) authenticates to `/admin` and reaches the full panel: all lead PII (contacts, entrustments, property requests, newsletter emails), listing publish/delete, and the upload surface behind finding #2. This is an anonymous → admin path.

**Reproducer (conditional on deployment):** if a production environment was seeded without `ADMIN_PASSWORD` set, `POST /admin/login` with `admin@example.com` / `password` succeeds. Whether production set the variable is **not verifiable from the repo** — treat as *must confirm*.

**Recommended fix:** Remove the fallback. Abort (throw) when `ADMIN_PASSWORD` is unset in a non-local environment, or better, never seed a password-bearing admin at all — create it with a one-time, expiring setup command. A known default that only warns is a credential, not a placeholder.

---

## 2. High — Post-auth remote code execution via image upload

**Location:** `backend/app/Filament/Resources/Properties/Schemas/PropertyForm.php:167-188` (both `FileUpload` fields), resolving in the framework to `vendor/filament/forms/src/Components/BaseFileUpload.php:136-137,261-268`.

```php
// BaseFileUpload.php:136-137 — default file name
return $component->shouldPreserveFilenames()
    ? $file->getClientOriginalName()
    : (Str::ulid() . '.' . $file->getClientOriginalExtension());
```
```php
// BaseFileUpload.php:261-268 — the only content-type fence
$this->acceptedFileTypes($types);   // image() passes ['image/*']
... return "mimetypes:{$types}";
```
`PropertyForm.php:167-188` sets `->disk('public')->directory('properties')` and never calls `preserveFilenames()`. The default name is random **but the original extension is preserved verbatim**.

**Path:** Filament's own code documents the hazard (`BaseFileUpload.php:378-388`): *"Preserving user-provided filenames on local or public disks can allow PHP file execution… `acceptedFileTypes()` validates MIME type but not extension."* MIME is sniffed from **content**; the extension is taken from the **client filename**. A file whose bytes begin with an image magic value (satisfying `mimetypes:image/*`) but whose submitted filename ends in `.php` is accepted and stored as `storage/app/public/properties/<ulid>.php`, reachable at `/storage/properties/<ulid>.php`.

**Impact:** If the web server executes `.php` under the document root — the common nginx `location ~ \.php$` block, and the `/storage` symlink resolves inside the webroot — this is server-side code execution: read `.env` (DB credentials, `APP_KEY`), pivot to the database, persist. The prerequisite is admin upload access, so it is a privilege escalation from "content admin" to "server compromise" rather than an anonymous path.

**Unverified step:** whether this deployment's web server executes PHP under `/storage`. The Laravel Cloud nginx template is not in the repo; the operator must confirm, but the code makes it possible and that is the defect.

**Recommended fix:** Restrict `acceptedFileTypes` to an explicit raster allow-list (`image/jpeg`, `image/png`, `image/webp`, `image/avif`) — do not use `image/*`, which admits `image/svg+xml` — **and** force the stored extension server-side from the validated MIME, never from the client filename. Both halves are needed: MIME allow-list blocks the `image/gif` PHP polyglot, and deriving the extension blocks the `.php` name.

---

## 3. Medium — Production env posture unverified; secrets in the working tree; `APP_DEBUG=true`

**Location:** `backend/.env:3` (`APP_KEY`, secret — not reproduced), `backend/.env:28` (`DB_PASSWORD`, secret — not reproduced), `backend/.env:2` (`APP_ENV=local`), `backend/.env:4` (`APP_DEBUG=true`).

**What I verified — the good news:** the file is **not committed**. The repo has zero commits (`git -C /home/admin/AGY/randestate rev-list --all --count` → `0`) and `git check-ignore -v backend/.env` → `backend/.gitignore:3:.env`. So these are not "compromised committed secrets"; there is nothing in history. The exposure is the plaintext file at rest.

**What I verified — the concern:** the working `.env` holds a non-default, real-looking `APP_KEY` and DB password, and runs with `APP_DEBUG=true`. If this file has ever been copied off the host (archive, screenshot, a `git add -f`, a support bundle), or if production inherits these values, both are compromised. `APP_DEBUG=true` in production would render stack traces on **non-API** routes; the API is protected by the custom handler regardless (see finding corroboration below), but `/` and any web route are not.

**Impact:** `APP_KEY` decrypts session/cookie data and any encrypted columns; the DB password is direct database access; debug mode leaks file paths, config, and query fragments on web routes.

**Recommended fix:** Confirm Laravel Cloud injects its own `APP_KEY`, DB credentials, and `APP_DEBUG=false` (its env is separate from this file). If this file or its values were ever shared, rotate the DB password and `APP_KEY`. Treat `APP_DEBUG=true` and `APP_ENV=local` as dev-only and assert `APP_DEBUG=false` in the deploy config.

---

## 4. Medium — Lead rate limiting collapses behind a proxy

**Location:** `backend/bootstrap/app.php:41-46` and `backend/app/Providers/AppServiceProvider.php:39-41`.

```php
// AppServiceProvider.php:39-41
RateLimiter::for('leads', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
```
```php
// bootstrap/app.php:43-46
explode(',', (string) env('TRUSTED_PROXIES', '')),
...
$middleware->trustProxies(at: $trustedProxies ?: null);
```

**Path:** `TRUSTED_PROXIES` defaults to empty and is absent from the working `.env`. With no trusted proxy, `$request->ip()` returns the immediate peer address — the load balancer, which is identical for every visitor. All anonymous lead submissions then share one 10/hour bucket. The route middleware is wired (`backend/routes/api.php:34-41`, `->middleware('throttle:leads')`) and the limiter is defined, so the mechanism works; it is the key that is wrong under a proxy.

**Impact:** Either of two failure modes depending on the edge, both real: (a) legitimately-misconfigured proxy → a single bot exhausts the bucket and the site's own contact/entrustment/request forms are dead for everyone for the rest of the hour (self-inflicted denial of service); or (b) if `TRUSTED_PROXIES='*'` were set naively, clients could spoof `X-Forwarded-For` and mint fresh buckets, defeating the limit. The code comment at `bootstrap/app.php:37-40` acknowledges exactly this.

**Recommended fix:** Set `TRUSTED_PROXIES` to the platform's actual proxy CIDRs in every deployed environment and confirm the resulting `$request->ip()`. Never use `'*'`. Consider keying the limiter on `ip` + a coarse fingerprint so one bad IP cannot starve a shared address space.

---

## 5. Low — Stored XSS via SVG upload

**Location:** `vendor/filament/forms/src/Components/FileUpload.php:131-134` (what `->image()` does), reached from `PropertyForm.php:169,180`.

```php
public function image(): static
{
    $this->acceptedFileTypes(['image/*']);   // includes image/svg+xml
    return $this;
}
```

**Path:** `image/svg+xml` matches `image/*`, so an SVG containing `<script>` is accepted and stored under `/storage/properties/…svg`. The React frontend embeds images via `<img src>` (`frontend/src/components/Gallery.tsx:45,88`, `frontend/src/components/PropertyCard.tsx:33`), where SVG scripts do **not** execute — but a direct navigation to the stored `.svg` URL renders it as a document in the site origin and runs the embedded script.

**Impact:** Script execution in the site's origin, usable against a logged-in admin who opens the URL (session/CSRF leveraging), and phishing on the real domain. Same admin-upload prerequisite as #2.

**Recommended fix:** Same as #2 — replace `image/*` with an explicit raster list. That single change closes both #2 and #5.

---

## 6. Low — `views_count` incremented on an unauthenticated `GET`

**Location:** `backend/app/Http/Controllers/Api/PropertyController.php:112-118`.

```php
public function show(Property $property): PropertyResource
{
    abort_unless($property->is_published, 404);
    $property->increment('views_count');   // a write, on GET
    ...
}
```

**Path:** `GET /api/properties/{slug}` writes on every request, with no auth, no dedupe, and no rate limit beyond the shared `api` limiter (120/min/IP, `AppServiceProvider.php:35-37`).

**Impact:** Any client can inflate `views_count` arbitrarily ("popular" sort at `PropertyController.php:31` keys on it), and a `GET` that mutates state is unsafe to cache or retry behind a CDN. This is a data-integrity/abuse issue, not a confidentiality one.

**Recommended fix:** Move view counting off the read path — a separate `POST /api/properties/{id}/view`, or a queued/aggregated counter with dedupe. If it must stay on `GET`, cap and rate-limit it explicitly.

---

## 7. Low — CORS defaults to wildcard

**Location:** no `config/cors.php` in the app (`ls config/ | grep -i cors` → none). The framework base config is loaded (`vendor/laravel/framework/src/Illuminate/Foundation/Bootstrap/LoadConfiguration.php:170-181`), giving `vendor/laravel/framework/config/cors.php:18-32`: `paths => ['api/*', 'sanctum/csrf-cookie']`, `allowed_origins => ['*']`, `supports_credentials => false`.

**Impact:** Bounded. `supports_credentials => false` means browsers will not attach cookies cross-origin, so this is not a credentialed-CSRF vector, and the API only exposes public catalogue data plus lead capture. Any site can read the catalogue and (within rate limits) submit leads from a browser. Low, but the intent should be explicit rather than inherited.

**Recommended fix:** Publish `config/cors.php` and set `allowed_origins` to the real frontend origin(s) — the frontend already calls the API same-origin (`frontend/src/lib/api.ts:192-255`, relative paths; dev proxy at `frontend/vite.config.ts:14-18`), so the wildcard buys nothing.

---

## 8. Low — Session cookie `Secure` flag unset

**Location:** `backend/config/session.php:172` (`'secure' => env('SESSION_SECURE_COOKIE')`), with `SESSION_SECURE_COOKIE` absent from `backend/.env:30-34` → resolves to `null` (false).

**Path:** The admin login session (`routes/web.php` + Filament panel) is carried by this cookie. With `secure` unset, the cookie may be sent over plaintext `http://` if any such request reaches the host.

**Mitigating context (verified):** `http_only` defaults true (`session.php:185`) and `same_site` defaults `lax` (`session.php:202`); `serialization` is `json` (`session.php:231`), avoiding PHP-gadget deserialisation even if `APP_KEY` leaks.

**Recommended fix:** Set `SESSION_SECURE_COOKIE=true` in production (HTTPS-only).

---

## 9. Info — Site-settings endpoint has no allow-list

**Location:** `backend/app/Http/Controllers/Api/SiteSettingController.php:11-17`.

```php
$settings = SiteSetting::query()->pluck('setting_value', 'setting_key');
return response()->json($settings);
```

Every row is returned. **Today this is not a live leak:** the only seeded keys are public marketing/contact values (`backend/database/seeders/SiteSettingSeeder.php:13-20` — tagline, company name, two phone numbers, public email, address). The finding is structural: a setting added later for an internal purpose (an API key reference, an internal phone) would be published by default, with no code change required to expose it.

**Recommended fix:** Return an explicit allow-list of public keys so exposure requires a deliberate edit.

---

## 10. Info — Production build ships sourcemaps

**Location:** `frontend/vite.config.ts:22` (`sourcemap: true`), producing `frontend/dist/assets/index-BHNP6Vi9.js.map` (1.9 MB).

**Impact:** Original TypeScript source is recoverable from the deployed bundle. No secrets are present in the frontend (grep below), so this is code disclosure/comments only.

**Recommended fix:** Disable sourcemaps for production builds or upload them to an error tracker instead of shipping them.

---

## Corroborating "checked, clean" evidence

These are the positive checks, each with the citation that makes the "clean" claim falsifiable rather than silent.

- **Property IDOR / unpublished access:** detail route binds on slug and hides it. `PropertyController.php:112-114` (`abort_unless($property->is_published, 404)`), `Property.php:70-73` (`getRouteKeyName() => 'slug'`), route constraint `routes/api.php:31-32`. The unpublished-vs-missing bodies are asserted identical by `tests/Feature/ApiErrorContractTest.php:27-38`.
- **Sort SQL injection:** allow-list is a `const` map; unknown keys fall back. `PropertyController.php:24-32,60,76`. No user string reaches `orderBy`'s column.
- **Search SQL injection:** `%`/`_` escaped, values passed as bindings. `Property.php:144-166`, esp. `:150`. A repo-wide grep for `DB::raw|whereRaw|orderByRaw|selectRaw|exec(|eval(|unserialize(` under `app/`, `routes/`, `config/`, `database/` returned **no matches**.
- **Mass assignment:** `is_admin` is outside `User::$fillable` (`User.php:15,45`) and asserted not assignable by `tests/Feature/AdminPanelAccessTest.php:39-51`. Lead models' `$fillable` match the validated fields exactly (`Contact.php:12`, `Entrustment.php:13-17`, `PropertyRequest.php:15-19`, `Newsletter.php:12`).
- **Lead PII through the public API:** no lead model is wrapped by any API resource; the only resources are Property/Governorate/Directorate/PropertyType (`app/Http/Resources/`), and `routes/api.php` exposes no lead read. Lead endpoints are write-only and return a message (`LeadController.php:18-48`).
- **Frontend XSS:** grep for `dangerouslySetInnerHTML|innerHTML|eval(|new Function|document.write` across `frontend/src` returned **no matches**; all dynamic strings render as React text nodes (`PropertyDetail.tsx:64,69,99`, `PropertyCard.tsx:34,51`); no `{!! !!}` in any Blade view.
- **SSRF:** grep for `file_get_contents|curl_|Http::|GuzzleHttp|fopen(` across `app/`, `database/`, `routes/`, `config/` returned **no matches**. The only file ingest is local: `ImportDlsLocations.php:25` reads a path under the project root and parses a local xlsx (`:98-148`).
- **API error hygiene:** a custom renderer maps everything to `{message}` and never emits traces, even with `APP_DEBUG=true`; 4xx vs 5xx messages split at `bootstrap/app.php:49-88`. Asserted by `tests/Feature/ApiErrorContractTest.php:40-90`.
- **Filament login brute-force:** rate limited to 5 attempts. `vendor/filament/filament/src/Auth/Pages/Login.php:48,70` (`use WithRateLimiting; $this->rateLimit(5)`), with a timeboxed comparison (`:85-113`).
- **Admin panel CSRF + auth:** `PreventRequestForgery` in the panel stack (`AdminPanelProvider.php:81`) and the `is_admin` gate via `FilamentUser::canAccessPanel` (`User.php:30-33`), tested at `AdminPanelAccessTest.php:18-37`.
- **Secrets not committed:** zero commits; `backend/.gitignore:3` ignores `.env`; `git check-ignore -v backend/.env` → `backend/.gitignore:3:.env`.
- **No secrets in the frontend:** grep for `APP_KEY|DB_PASSWORD|ADMIN_PASSWORD|password|secret|token|api_key` in `frontend/src` returned only unrelated CSS/token comments.

## Limits of this review

- No dynamic testing (the app was not run, no requests issued). All behaviour is reasoned from source plus the existing test suite's assertions.
- Findings 1, 2 and 4 hinge on values/config outside the repository (Laravel Cloud env vars, the platform nginx config). They are reported as *conditional* for a human to confirm, not as confirmed exploitation.
- `vendor/` was consulted only to establish the behaviour of Filament calls the app makes; it is not an audit of the dependencies themselves. Dependency CVEs (`composer.lock` / `package-lock.json`) were out of scope.
