# API contract review — randestate public API

**Reviewer:** `api-designer`
**Date:** 2026-10-05
**Scope:** `backend/routes/api.php`, `backend/app/Http/Controllers/Api/*`, `backend/app/Http/Resources/*`, `backend/app/Http/Requests/*`, `backend/bootstrap/app.php`, plus the models/migrations/providers those reach. Supporting vendor behaviour cited from `backend/vendor/laravel/framework/`.
**Purpose:** independent check that the contract supports the React frontend about to be written.
**Constraint:** read-only. No project file was created, edited or deleted.

Verification method: the application was booted with `DB_CONNECTION=sqlite DB_DATABASE=":memory:"` and requests were dispatched through the HTTP kernel in-process (`Illuminate\Http\Request::create` → `app()->handle`), which exercises the real middleware stack, router, form requests and exception handler. Commands and outputs are reproduced inline. **I did not run the 64-test suite** — that claim is yours, not mine.

---

## Summary

| # | Sev | Finding | Location |
|---|---|---|---|
| 1 | **Blocker** | `APP_DEBUG=true` leaks full stack traces, absolute file paths and exception classes on every 404/500 | `.env:4`, `backend/bootstrap/app.php:18-21` |
| 2 | **Blocker** | 404 body is inconsistent *and* leaks the Eloquent model class; the unpublished case returns `{"message":""}` | `backend/app/Http/Controllers/Api/PropertyController.php:87` |
| 3 | **Blocker** | `min_price`/`max_price` validation ceiling (11 digits) exceeds the `decimal(12,2)` column (10 digits) → validated, then 500 on MySQL | `StorePropertyRequestRequest.php:23-24` vs `2026_10_01_000800_create_property_requests_table.php:19-20` |
| 4 | **High** | No machine-readable error `code` anywhere; `message` is the first error message + `"(and N more errors)"` | vendor `Handler.php:908-914`, `ValidationException.php:85-102` |
| 5 | **High** | Success envelope is not one shape: 6 GETs wrap in `data`, site-settings and all 4 POSTs do not | `SiteSettingController.php:16`, `LeadController.php:22,33,40,47` |
| 6 | **High** | Listing endpoint ships the full `longText` description + entire gallery on every card; no field selection | `PropertyResource.php:23,29`, `2026_10_01_000400_create_properties_table.php:15` |
| 7 | **High** | Bad input fails silently: unknown `sort` falls back to `newest`, unknown query params are ignored entirely | `PropertyController.php:44,49` |
| 8 | **High** | Rate limits are per-IP on an anonymous API and `trustProxies()` is unconfigured → one bucket behind any LB; `Retry-After` is not JS-readable | `AppServiceProvider.php:36,40`, `bootstrap/app.php:15-17`, vendor `config/cors.php` |
| 9 | **Medium** | No idempotency key; 3 of 4 lead POSTs duplicate on retry | `LeadController.php:20,38,45` |
| 10 | **Medium** | `page` past `last_page` returns 200 with contradictory meta (`current_page:99, last_page:1`) | verified at runtime |
| 11 | **Medium** | `search` is a 6-column leading-wildcard `LIKE` incl. `longText` — unindexable full scan; no relevance ranking; doesn't match location names | `Property.php:126-142` |
| 12 | **Medium** | No API versioning strategy of any kind | `routes/api.php:20-37` |
| 13 | **Medium** | Site settings are schema-less: unknown key ≠ typo, missing key ≠ unconfigured; all values are strings | `SiteSettingController.php:13-16`, `SiteSettingSeeder.php:13-19` |
| 14 | **Low** | `views_count` increments on every GET, no dedupe — feeds `sort=popular` and React StrictMode double-invokes | `PropertyController.php:89` |
| 15 | **Low** | `sort=popular` sorts an unindexed column; offset pagination over it | `2026_10_01_000400_create_properties_table.php:42-47` |
| 16 | **Low** | No leads can be tied to a listing — no `property_id` column or request field | `2026_10_01_000800:11-26`, `2026_10_01_000700:11-24` |
| 17 | **Low** | No ETag / `Cache-Control` on any read endpoint | grepped: no matches |

---

## Answers to your six questions

### 1. Pagination envelope — standard Laravel, unmodified

**Standard `AnonymousResourceCollection`.** Nothing custom: no `ResourceCollection` subclass, no `additional()`, no `paginationInformation()` override. Grep for `withoutWrapping`/`::wrap(`/`ResourceCollection` across `app/`, `bootstrap/`, `config/`, `routes/` returns only the `use … AnonymousResourceCollection` import lines. The wrapper is the framework default `'data'` (`vendor/…/Http/Resources/Json/JsonResource.php:52`), built by `PaginatedResourceResponse::toResponse()` (`vendor/…/PaginatedResourceResponse.php:17-28`) and `meta()`/`paginationLinks()` (`:50-98`).

Exact keys, captured at runtime from `GET /api/properties?sort=price_asc&per_page=2`:

```
TOP-LEVEL KEYS: data, links, meta
META KEYS:      current_page, from, last_page, links, path, per_page, to, total
LINKS KEYS:     first, last, prev, next
META:           {"current_page":1,"from":1,"last_page":2,"path":"http://localhost/api/properties","per_page":2,"to":2,"total":3}
META.LINKS[0]:  {"url":null,"label":"&laquo; Previous","page":null,"active":false}
DATA[0] KEYS:   id, title, slug, description, price, size, bedrooms, bathrooms, image, images,
                village, basin, neighborhood, plot_number, is_featured, views_count,
                property_type, governorate, directorate, created_at
```

TypeScript type for your component:

```ts
type Page<T> = {
  data: T[];
  links: { first: string|null; last: string|null; prev: string|null; next: string|null };
  meta: {
    current_page: number; from: number|null; last_page: number;
    links: Array<{ url: string|null; label: string; page: number|null; active: boolean }>;
    path: string; per_page: number; to: number|null; total: number;
  };
};
```

Four things that will bite the component:

- **`meta.from` / `meta.to` are `null` on an empty page**, not `0`. Confirmed: `?sort=bogus` → `"from":null,"to":null`. (`LengthAwarePaginator::toArray()`, `vendor/…/LengthAwarePaginator.php:206-223` — `firstItem()`/`lastItem()` return null when the collection is empty.)
- **`meta.links[].label` contains HTML entities** — `"&laquo; Previous"`, `"Next &raquo;"`. Render your own labels; never print `label`.
- **`meta.links` contains ellipsis entries with `url: null`** and **no `page` key** (`vendor/…/LengthAwarePaginator.php:117`). Filter on `url !== null && page !== null`.
- **`meta.path` and every URL in `links` are absolute, built from the request host.** Harmless, but do not treat `meta.path` as a stable API base.

Page size: `per_page` defaults to **12**, hard cap **60** (`PropertyController.php:66`, `:45`). `per_page=500` is a **422, not a silent clamp** — verified, and locked in by `tests/Feature/PropertyApiTest.php:246`. Query string is preserved into the URLs via `->withQueryString()` (`PropertyController.php:67`), confirmed in the runtime output above.

### 2. Error shape for forms — consistent, and good news

**422 layout, identical across all four endpoints including the `after()` hook:**

```json
{ "message": "<prose>", "errors": { "<field>": ["<msg>", "<msg>"] } }
```

`errors` is `field → string[]`, always. Verified for all four:

```
POST /api/contacts          422  {"message":"The first name field is required. (and 4 more errors)","errors":{"first_name":["The first name field is required."],"last_name":[...],"email":[...],"subject":[...],"message":[...]}}
POST /api/newsletter        422  {"message":"The email field must be a valid email address.","errors":{"email":["The email field must be a valid email address."]}}
POST /api/entrustments      422  {"message":"The first name field is required. (and 5 more errors)","errors":{"first_name":[...],"last_name":[...],"email":[...],"location":[...],"description":[...],"service_type":[...]}}
POST /api/property-requests 422  {"message":"The max_price value must be greater than or equal to min_price.","errors":{"max_price":["The max_price value must be greater than or equal to min_price."]}}
```

The cross-field case behaves identically — the `after()` hook writes through the same `MessageBag` (`StorePropertyRequestRequest.php:59`), so `errors.max_price` is a normal one-element array. **A shared `errors: Record<string, string[]>` handler works unchanged across all four.** No inconsistency to defend against here. Also note `GET` filter validation produces the same shape (see §3), so one handler covers reads too.

Three caveats for the handler, all confirmed:

1. **`message` is not a summary, it is the first error message** plus `"(and N more errors)"` — `ValidationException::summarize()` at `vendor/…/Validation/ValidationException.php:85-102`. It changes with field order and it names a field. Never render `message`; render `errors`.
2. **`message` is the only key on 404/429/500 — `errors` is absent entirely.** A handler that does `Object.entries(body.errors ?? {})` is safe; one that does `Object.entries(body.errors)` throws.
3. **There is no machine-readable code.** See finding 4.

### 3. Cascading filters — confirmed working

`GET /api/directorates?governorate_id=N` validates `exists:governorates,id` (`LocationController.php:27`) and applies `->where('governorate_id', $id)` (`:31`). Verified: with two governorates and one directorate each, `?governorate_id=1` returned exactly one directorate.

**Unknown id → 422, not 404, not an empty list.** Verified:

```
GET /api/directorates?governorate_id=999999 -> 422  {"message":"The selected governorate id is invalid.","errors":{"governorate_id":["The selected governorate id is invalid."]}}
GET /api/directorates?governorate_id=abc    -> 422  {"message":"The governorate id field must be an integer.","errors":{"governorate_id":["The governorate id field must be an integer."]}}
```

Also covered by `tests/Feature/LocationApiTest.php:44-47`.

Three things that matter for your dropdown:

- **`/api/directorates` is optional.** `GET /api/governorates` already embeds every directorate (`LocationController.php:20`, `GovernorateResource.php:23`), verified. For 12 governorates, fetch once and cascade client-side; `/api/directorates` is only needed if you want a smaller payload or a re-fetch.
- **No cross-field consistency check.** `GET /api/properties?governorate_id=1&directorate_id=2` where directorate 2 belongs to governorate 2 returns **200 with `data: []` and `total: 0`**, verified. A mismatched pair is indistinguishable from "no listings here".
- **A bad `governorate_id` is 422, so a naive UI renders it as "no results".** Your dropdown must only ever send ids it got from `/api/governorates`.

### 4. Site settings — yes, a flat map, with two caveats

`SiteSettingController.php:13-16`:

```php
$settings = SiteSetting::query()->pluck('setting_value', 'setting_key');
return response()->json($settings);
```

Verified output: `{"phone":"+962"}`. No `data` wrapper, no `meta`, no `links`.

**Safe to iterate?** Yes, `Object.entries()` / `for…in` are safe. Two caveats I verified rather than assumed:

- **The JSON type flips between object and array.** Non-empty → `{…}`. **Empty table → `[]`, a JSON array, not `{}`.** Verified, and deliberately locked in by your own test at `tests/Feature/SiteSettingApiTest.php:36` (`assertExactJson([])`). `Object.entries([])` is `[]` so iteration is fine, but if you hand this to a schema validator or spread it, the empty case is the one that diverges from your declared type. Normalise at the fetch boundary.
- **Every value is a non-null string.** `setting_value` is `text NOT NULL` (`2026_10_01_000900_create_site_settings_table.php:14`). A numeric or boolean setting arrives as `"1"` / `"true"`. Coerce explicitly; do not rely on JSON types.

The design risk you should know about, rather than a shape problem: **the key set is open and unversioned.** `setting_key` is a free-text unique column (`…000900:13`); only 5 keys are seeded (`SiteSettingSeeder.php:13-19`: `footer_tagline`, `company_name`, `contact_phone`, `contact_email`, `contact_address`); an admin can add one in Filament at any moment. Given a response, the client cannot distinguish *unknown key* from *my typo*, nor *key absent* from *not configured yet* — both are `undefined` in the footer. If you keep this shape, add a typed constant list on the frontend and a "missing required setting" dev-time warning. If that is more friction than it is worth, a `/api/site-settings` that returns `{"values":{…},"schema_version":1}` is additive later.

### 5. Gaps for the UI — concrete, by screen

#### Listings grid

| Missing | Evidence |
|---|---|
| **No facet counts at all.** No per-governorate / directorate / type / price-bucket result counts, so no "(12)" next to filter options | `GovernorateResource.php:19-24` has no `properties_count`; `DirectorateResource.php:19-24` likewise; `PropertyTypeResource.php:19-23` likewise |
| **No unfiltered total.** `meta.total` is post-filter only; you cannot render "showing 4 of 312" | `PropertyController.php:66-67` — a single `paginate()` on the filtered query |
| **`bedrooms` / `bathrooms` cannot be filtered** even though the columns exist and are exposed | columns at `2026_10_01_000400:19-20`; exposed at `PropertyResource.php:26-27`; **absent** from the rules at `PropertyController.php:35-46`. Verified: `?bedrooms=3` is ignored, `total` unchanged |
| **No relevance sort**, because there is no relevance score | `search()` is an unordered `OR` of six `LIKE`s (`Property.php:134-141`); `SORTS` has no relevance key (`PropertyController.php:23-31`) |
| **No `is_featured` filter, no `has_images` filter**, no multi-key sort, no `page[size]`/`sort[]` style params | `PropertyController.php:23-31`, `:35-46` |
| **No cursor pagination.** Offset only, so deep pages drift under writes | `PropertyController.php:66` |
| **No related/similar listings** | no such route in `routes/api.php:20-37` |
| **`/api/properties/featured` is hard-capped at 6**, unpaginated, no `meta` — you cannot ask for 8 or page through it | `PropertyController.php:79` (`->limit(6)->get()`) |
| **`per_page>60` is a 422, not a clamp** | `PropertyController.php:45`; verified; `tests/Feature/PropertyApiTest.php:246` |

**"No results" vs "error" — you asked specifically.** This is actually *fine*, and I verified all four branches:

```
200 {"data":[],"meta":{…,"total":0}}          ← genuinely no matches
422 {"message":…,"errors":{…}}                  ← bad filter value  (e.g. governorate_id=99999)
404 {"message":…}                              ← unknown slug
429 {"message":"Too Many Attempts."}          ← throttled
```

Status code is a sufficient discriminator. The trap is that **two of those are 200-with-wrong-data rather than an error**: an unknown `sort` returns 200 sorted by `newest` (verified, `?sort=bogus`), and a mismatched `governorate_id`/`directorate_id` pair returns 200 with `total: 0` (verified). Neither is detectable from the response. Fix them in the frontend by only ever sending ids and sort keys from a hard-coded allow-list.

#### Property detail + gallery

- **`images` is a flat `list<string>` of URLs.** `PropertyResource.php:29` → `Property.php:70-75`. No `alt`, no `width`/`height` (you cannot reserve aspect-ratio space → layout shift), no caption, no explicit ordering contract, and no way to mark which gallery entry is the cover other than comparing against `image`.
- **`image` can be `null`.** `Property.php:62-65`, verified `null` in output and asserted at `tests/Feature/PropertyApiTest.php:182`. There is no `placeholder` URL field, so the fallback is your asset, not the API's.
- **No lead can be attached to a listing.** `property_requests` and `entrustments` have no `property_id` column (`2026_10_01_000800:11-26`, `2026_10_01_000700:11-24`), and no FormRequest accepts one (`StorePropertyRequestRequest.php:16-30`, `StoreEntrustmentRequest.php:15-27`). **Your "Contact about this property" form cannot record which property it was about.** For a real-estate site this is the single largest functional gap — decide it before you build the detail page, not after.
- **`views_count` increments on every single GET with no dedupe.** `PropertyController.php:89`. A React 18 StrictMode double-invoke, an image prefetch, an SSR pass and a crawler all inflate it, and it is the sort key behind `sort=popular`. Verified +1 per call.
- **Only `created_at` is exposed** (`PropertyResource.php:39`), no `updated_at` → no "price updated" or freshness signal.
- **No canonical URL, no structured-data hints**, and `slug` is only guaranteed unique at insert time via a save hook (`Property.php:38-50`), so old slugs are never preserved as redirects.

#### Homepage

- Featured is capped at 6 with no total and no pagination (`PropertyController.php:79`) — see above.
- **No hero / banner / section endpoint.** All you have is `site-settings`, which seeds 5 text keys and no `logo`, no social links, no map embed, no default locale, no feature flags (`SiteSettingSeeder.php:13-19`).

#### The four lead forms

- **201 returns `{"message":"…"}` and nothing else** (`LeadController.php:22,33,40,47`) — no created id, no reference/ticket number, no echo of what was saved. The user cannot quote a reference, and you cannot reconcile a retry.
- **No idempotency key anywhere** (grepped `idempot` across `app/`, `routes/`, `bootstrap/`, `tests/`: only comments about `firstOrCreate`). `newsletter` is naturally idempotent (`LeadController.php:31`) but the other three use `::create()` (`:20`, `:38`, `:45`) → **a double-clicked submit or a network retry writes two rows.**
- **`newsletter` returns 201 on a no-op re-subscribe** (`LeadController.php:33`, asserted at `tests/Feature/LeadApiTest.php:60-66`) — semantically 200, and it tells the caller nothing about whether the address was new.
- **No status endpoint.** You cannot show "we received your request, reference X" with a lookup, which is what lead forms normally do.
- **`service_type` exists on `entrustments` but not `property_requests`** (`StoreEntrustmentRequest.php:26`; absent from `StorePropertyRequestRequest.php:16-30`). Confirm that asymmetry is intentional.
- **No spam defence beyond the rate limit** — no honeypot, no captcha, no email verification (grepped: no matches). Four unauthenticated write endpoints with `10/hour` per IP is a thin perimeter.

---

## Detail

### Finding 1 — `APP_DEBUG=true` leaks stack traces on every error (Blocker)

`.env:4` is `APP_DEBUG=true`. `bootstrap/app.php:18-21` registers **only** `shouldRenderJsonWhen` — there is no `$exceptions->render()` override, so Laravel's default handler runs, and its debug branch adds `exception`, `file`, `line` and `trace` (`vendor/…/Foundation/Exceptions/Handler.php:1136-1141`).

Verified with the project's own `.env` (debug on):

```
GET /api/properties/<unpublished-slug> -> 404
{
  "message": "",
  "exception": "Symfony\\Component\\HttpKernel\\Exception\\NotFoundHttpException",
  "file": "/home/admin/AGY/randestate/backend/vendor/laravel/framework/src/Illuminate/Foundation/Application.php",
  "line": 1445,
  "trace": [ … 40 frames, absolute paths, including
     { "file": ".../app/Http/Controllers/Api/PropertyController.php", "line": 87,
       "function": "abort_unless", "class": "App\\Http\\Controllers\\Api\\PropertyController" } … ]
}
```

That is the filesystem layout and the controller source path, handed to any anonymous caller, on the most commonly hit error in the whole API. `{"message":""}` is itself a bug: `abort_unless($cond, 404)` (`PropertyController.php:87`) passes no message, so even with debug off the body is an empty string.

Fix, in order of importance: set `APP_DEBUG=false` in the deployed environment; then override `render()` in `bootstrap/app.php` to force a single API error shape for `NotFoundHttpException` and friends. I have not changed anything — read-only review.

### Finding 2 — the two 404 cases have different bodies, one leaking the model class (Blocker)

With `APP_DEBUG=false`, verified:

```
GET /api/properties/unknown-slug-xyz -> 404  {"message":"No query results for model [App\\Models\\Property] unknown-slug-xyz"}
GET /api/properties/<unpublished>     -> 404  {"message":""}
GET /api/properties/nope/extra        -> 404  {"message":"The route api/properties/nope/extra could not be found."}
GET /api/nope                         -> 404  {"message":"The route api/nope could not be found."}
```

Three distinct bodies for one status code. The first leaks the internal Eloquent class name and echoes the attacker-supplied slug back — it comes from `Handler::prepareException()` converting `ModelNotFoundException` while preserving its message (`vendor/…/Handler.php:773`) with the message text built at `vendor/…/Database/Eloquent/ModelNotFoundException.php:42-47`. Routing 404s also leak the attempted path.

Consequences for your frontend: you cannot key any user-facing 404 copy off `message`, and you cannot tell "never existed" from "withdrawn" from "wrong URL". All three should be one opaque `{"message":"Not found.","code":"not_found"}`.

### Finding 3 — validated price range exceeds the column width (Blocker, MySQL-only)

`StorePropertyRequestRequest.php:23-24` caps at `max:99999999999` (11 integer digits). The column is `decimal(12, 2)` (`2026_10_01_000800_create_property_requests_table.php:19-20`) → 10 integer digits, max `9999999999.99`.

Verified on SQLite, which does not enforce numeric width (`Schema::getColumnType()` returns `"numeric"`):

```
POST /api/property-requests  min_price=99999999999   (11 nines) -> 201 {"message":"Property request received."}
stored value: "99999999999.00"
POST /api/property-requests  min_price=999999999999  (12 nines) -> 422 (rule catches it)
```

So the rule admits a value the schema cannot hold. **I could not execute this against MySQL** — it is unreachable from here — so the failure mode is inferred, not observed: MySQL in default strict mode rejects an out-of-range `DECIMAL` with error 1264 on insert, which surfaces as an uncaught `QueryException` → **500 with a stack trace** (see finding 1). Your whole test suite is green precisely because SQLite silently accepts it.

Fix: `max:9999999999` on both bounds (and check `Entrustment`/`Contact`/`Newsletter` for the same class of gap — I checked, `size`, `bedrooms`, `bathrooms` all fit their columns, and `price` is the only decimal on an API-writable table). Then add one test asserting the boundary, so SQLite can't hide it again.

### Finding 4 — no machine-readable error code (High)

Every error body is `{"message": <string>}` (`Handler::invalidJson`, `vendor/…/Handler.php:908-914`) with no `code`, no `status`-independent discriminator, no field-level `code` inside `errors`. `message` is prose generated per-request (`ValidationException::summarize()`, `vendor/…/ValidationException.php:85-102`).

For your immediate forms work this is survivable — `errors` keys and array-of-strings is stable and sufficient. What you cannot do: distinguish "invalid email" from "email already used" programmatically, localise by key, or branch on `rule` rather than on English text. Add `code` at the envelope level and per-rule messages before you have clients; adding it later is additive and safe, removing it never will be.

### Finding 5 — the success envelope is not one shape (High)

| Endpoint | Top-level shape |
|---|---|
| `GET /api/properties` | `{data, links, meta}` (`PropertyController.php:69`) |
| `GET /api/properties/featured` | `{data}` — **no `links`, no `meta`** (`PropertyController.php:82`) |
| `GET /api/properties/{slug}` | `{data: {…}}` (`PropertyController.php:91`) |
| `GET /api/governorates` | `{data}` (`LocationController.php:19-21`) |
| `GET /api/directorates` | `{data}` (`LocationController.php:35`) |
| `GET /api/property-types` | `{data}` (`LocationController.php:40-42`) |
| `GET /api/site-settings` | **bare `{…}`, no `data`** (`SiteSettingController.php:16`) |
| `POST /api/{contacts,newsletter,entrustments,property-requests}` | **bare `{"message":"…"}`, no `data`** (`LeadController.php:22,33,40,47`) |

A generated client will type 5 of 11 endpoints as "may or may not have `data`". Note `/api/properties/featured` returning a bare `{data}` while `/api/properties` returns `{data, links, meta}` is the one that will actually hurt: a shared `<PropertyGrid items={…}>` fed by both will hit `undefined.meta` on the homepage.

### Finding 6 — list payload is unbounded (High)

`PropertyResource.php:23` returns `description`, which is `longText` (`2026_10_01_000400:15`) — effectively unbounded. `:29` returns the entire `images` array. The **same** resource class serves list and detail (`PropertyController.php:69` and `:91`); there is no `PropertySummaryResource`, no `?fields=`, no `?include=`.

Verified: a single `GET /api/properties` row carried a full five-paragraph description. At `per_page=60` you are shipping 60 full descriptions plus 60 galleries to render a grid of thumbnails. Nothing in the contract lets you turn that off. Also note `search()` matches against this same `longText` column (`Property.php:136`), so the payload and the query cost share a root cause.

### Finding 7 — bad input fails silently (High)

`'sort' => ['nullable', 'string']` (`PropertyController.php:44`) with a silent fallback (`PropertyController.php:49`). The allow-list itself is excellent — the PHPDoc at `:13-22` explains exactly why `-price` is dangerous, and `tests/Feature/PropertyApiTest.php:109-132` guards the direction bug. **But it is a `private const` that is never exposed**, so the client has no way to discover valid keys.

Verified:
```
GET /api/properties?sort=bogus      -> 200  (ordered by newest, no signal that the key was ignored)
GET /api/properties?price_min=1     -> 200  (query param silently ignored, total unchanged)
GET /api/properties?bedrooms=3      -> 200  (query param silently ignored, total unchanged)
```

A typo in your URL builder produces plausible-looking wrong results, forever, with no error. Same for any filter name you invent. Minimum fix: add `Rule::in(array_keys(self::SORTS))` to the rule set so a bad key is a 422, and expose the valid keys (a `GET /api/properties/meta`, or `meta` in the response). Also consider rejecting unknown query keys outright — silently-ignored params are how frontend bugs become "the search is broken" support tickets.

### Finding 8 — rate limiting will misfire behind a proxy, and the client can't read the retry hint (High)

`AppServiceProvider.php:35-41` keys both limiters on `$request->ip()`. The API is anonymous — no route in `routes/api.php:20-37` has auth middleware — so IP is the only identifier, which the code acknowledges at `:28-32`.

`bootstrap/app.php:15-17` configures **only** `throttleApi('api')`. There is no `trustProxies()` call (grepped `bootstrap/` and `app/Providers/`: no matches), and `Illuminate\Http\Middleware\TrustProxies::$proxies` defaults to `null` (`vendor/…/TrustProxies.php:15`). `TrustProxies` *is* in the global stack — it appeared in the runtime trace. Consequence: behind any load balancer, CDN, or reverse proxy, `$request->ip()` is the **proxy's** IP, so every visitor on earth shares one bucket. `POST /api/newsletter` would then allow 10 submissions per hour **site-wide**, and reads 120/min site-wide.

Verified 429 shape and headers:
```
POST /api/newsletter attempt 11 -> 429  {"message":"Too Many Attempts."}
  headers: {"retry-after":"3600","x-ratelimit-limit":"10","x-ratelimit-remaining":"0","x-ratelimit-reset":"1791205609","access-control-allow-origin":"*"}
```

And the client **cannot read those headers**: `exposed_headers` is `[]` in the framework CORS default (`vendor/laravel/framework/config/cors.php`), which applies because the app has no `config/cors.php` and `LoadConfiguration::getBaseConfiguration()` merges the framework's config directory (`vendor/…/LoadConfiguration.php:204-213`). Confirmed at runtime — `access-control-expose-headers` is absent from the response. Browser JS sees an opaque 429 with no `Retry-After`.

Two more things about this limiter: `10/hour` keyed on IP means one user behind a Jordanian mobile carrier NAT or a shared office is locked out mid-session with no recourse. And `.env:40` sets `CACHE_STORE=database`, so the limiter does a cache-table read+write on **every** request including reads.

CORS itself is fine, by the way — `paths: ["api/*","sanctum/csrf-cookie"]`, `allowed_origins: ["*"]`, `allowed_methods: ["*"]`, `allowed_headers: ["*"]`, and `access-control-allow-origin: *` was present on every response I captured. A cross-origin React app will work out of the box. The only thing missing is `exposed_headers`.

### Finding 9 — no idempotency on three of four lead endpoints (Medium)

`Contact::create` (`LeadController.php:20`), `Entrustment::create` (`:38`), `PropertyRequest::create` (`:45`). No `Idempotency-Key` support anywhere in the app. These are the classic casualties: user double-click, mobile network retry, React re-submit on re-mount. Each produces a duplicate lead row and the sales team sees two. `newsletter` is the one that's safe, via `firstOrCreate` (`:31`).

At minimum, return the created `id` so the client can dedupe client-side; properly, accept `Idempotency-Key` and cache the response per key. This is additive.

### Finding 10 — out-of-range page yields contradictory meta (Medium)

```
GET /api/properties?page=99 -> 200
{"data":[],"links":{…,"prev":".../api/properties?page=98","next":null},
 "meta":{"current_page":99,"from":null,"last_page":1,…,"total":1}}
```

A React component computing `current_page / last_page` gets `99`. Clamp or 404 on `page > last_page`.

### Finding 11 — search cost and relevance (Medium)

`Property.php:126-142`: `LIKE '%term%'` across `title`, `description`, `village`, `basin`, `neighborhood`, `plot_number`. Leading wildcard → no index usable; `description` is `longText` (`2026_10_01_000400:15`); no `FULLTEXT` index exists (grepped `database/migrations/`: no match). Every debounced keystroke is a scan of published rows. `%` and `_` are correctly escaped (`:132`) — good, that is a real injection-adjacent hazard handled properly.

Two functional gaps: there is **no ranking** (an unordered `OR`, so a hit in `title` ranks the same as a hit in `description`), and location names are **not searchable** — searching "عمّان" will not find listings in Amman governorate unless the string happens to appear in one of the six text columns. For a location-driven property site that is probably wrong.

### Finding 12 — no versioning (Medium)

No `/api/v1` prefix (`routes/api.php:20-37` — routes are registered bare), no `Accept`-header versioning, no deprecation policy; grepped for `api/v1|prefix|withVersion`: no matches. Filament provides the admin versioning but that is a separate surface.

With zero clients this is the cheapest moment to decide. Additive-only is defensible for this API (new filter, new field, new resource = safe; renaming or retyping a field = breaking). If you want a segment, add `/api/v1` **now** — adding it later means a redirect for every consumer. My recommendation: stay unversioned, declare additive-only in writing, and treat any field removal or retype as a v2 event.

### Finding 13 — site settings are schema-less (Medium)

Covered in detail under question 4. The mechanism is sound and cheap; the risk is that an unversioned, untyped key set gives you no way to tell a typo from a new key. Five seeded keys only (`SiteSettingSeeder.php:13-19`), no logo/socials/map/locale/flags.

### Findings 14–17 (Low)

- `views_count` increments unconditionally (`PropertyController.php:89`) and feeds `sort=popular` (`PropertyController.php:30`). No session/IP dedupe window, so SSR + StrictMode + prefetch inflate it. If `popular` drives the homepage, the ranking is noise.
- `views_count` has **no index** — `2026_10_01_000400:42-47` indexes `is_published` composites, `property_type_id`, `governorate_id`, `directorate_id`, but not `views_count`. `sort=popular` is a filesort over every published row, then offset. Same for `created_at`-leading sorts under a filter, and for combined `governorate_id`+`directorate_id`+`property_type_id` (no composite). Fine at test scale; a scan at real scale.
- No lead-to-listing linkage (see §5). No `property_id` column, no request field.
- No `ETag`/`Cache-Control` on any read endpoint (grepped `app/`, `routes/`, `bootstrap/`: no matches). A React SPA re-fetching `site-settings` and `governorates` on every mount pays full price for identical data. `site_settings` even has a comment saying it's read on nearly every request (`app/Models/SiteSetting.php:14-17`) while doing nothing about it.

---

## What I checked and found nothing wrong with

Reporting these so you don't re-spend the time:

- **Pagination envelope** — standard, unmodified, fully characterised above. No custom collection subclass anywhere.
- **422 shape across all four lead endpoints, including the `after()` cross-field hook** — consistent. `field → string[]` in every case. A shared handler works.
- **Cascading governorate → directorate** — validates, filters, 422s on unknown. Works as designed.
- **CORS** — works out of the box for a cross-origin React app, from framework defaults (only `exposed_headers` is wrong). No `config/cors.php` needed.
- **Sort-key injection** — allow-list is correct and regression-tested. `SORTS` values are `[column, direction]` pairs, never interpolated user input (`PropertyController.php:23-31`, `:49`).
- **`search` LIKE metacharacters** — `%` and `_` escaped at `Property.php:132`.
- **Pagination tie-breaking** — `->orderBy('id')` at `PropertyController.php:65` makes offset pagination deterministic; regression-tested at `tests/Feature/PropertyApiTest.php:186-202`.
- **N+1** — three relations eager-loaded (`PropertyController.php:61`), asserted at `tests/Feature/PropertyApiTest.php:249-261`.
- **Unpublished listings** — filtered in the list (`Property.php:110-113`) and re-checked in `show` (`PropertyController.php:87`). No leak path found.
- **Lead payload vs schema** — I checked every FormRequest field against its migration column. `subject`, `location`, `description`, `phone`, name lengths all fit, and `enum('service_type', ['rent','sell'])` matches `Rule::in(['rent','sell'])`. The only mismatch is finding 3.
- **Ownership / authorisation** — not applicable: everything is either public catalogue data or an unauthenticated write with no owner. Nothing to leak by IDOR. (Four open write endpoints is the residual concern — see finding 8 / §5.)

---

## Not verified

Stated plainly rather than guessed:

1. **Anything MySQL-specific.** MySQL is unreachable from here, so every result above is from SQLite in-memory. Unverified consequences: the decimal overflow in finding 3 (inferred from `decimal(12,2)` semantics + MySQL strict mode), index selection, `LIKE` cost against `longText`, and **`orderBy('name_ar')` collation** (`LocationController.php:20,32,41`) — on MySQL's default `utf8mb4_0900_ai_ci` the Arabic alphabetical ordering your dropdown shows will not match what SQLite's byte-order sort produced in the tests. Assume the location dropdown order changes when you switch to MySQL, and that it is wrong.
2. **The 64-test suite.** Not run. I verified behaviour by direct in-process dispatch instead, which is a different (and, for response shapes, more direct) method.
3. **Production `APP_DEBUG`.** I read `.env:4` in this repo. What is actually set in the deployed environment is unknown to me.
4. **Anything about a frontend that does not exist yet.** Section 5 is a prediction of what your four screens will need, grounded in what the contract does and does not return.
5. **Runtime environment caveats.** I booted with `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`. Under your real `.env` (`database`/`database`/`database`) the limiter and session write to the DB; I did not exercise that.

---

## Recommendation before you start writing React

Blocking, in this order:

1. `APP_DEBUG=false` in the deployed env, plus a `render()` override in `bootstrap/app.php` giving one error envelope with a `code`. (findings 1, 2, 4)
2. Cap `min_price`/`max_price` at `9999999999`. (finding 3)
3. `trustProxies()` + `exposed_headers` for the rate-limit headers. (finding 8)
4. Decide the `property_id` question on leads. It changes your detail-page and form design. (§5)

Non-blocking but cheap, and additive so you can do them while the frontend is being written: `Rule::in()` on `sort` + expose the valid keys; `bedrooms`/`bathrooms` filters; a `PropertySummaryResource` for the list; a consistent `{data: …}` wrapper; `Idempotency-Key` on the three `::create()` endpoints; a few facet counts on the location resources.

Full endpoint table (method, path, auth, request, success, every failure case) is in the handoff document: `audits/2026-10-05-handoff-api-designer-to-backend-engineer.md`.
