# Handoff — Architecture & Contracts → Backend Engineering

**Task:** Independent review of the randestate public API contract (`/api/*`, read-only catalogue + four lead-capture POSTs) to determine whether it supports a React frontend about to be built. Requested by the project owner, explicitly read-only.
**State:** `done` (review) / `partial` (nothing implemented — read-only was an explicit constraint, so every fix below is still open)

## Changed

No project file was created, edited or deleted. Only two documents were added, both in `audits/`:

| File | Change |
|---|---|
| `randestate/audits/2026-10-05-api-designer-public-api-contract.md` | The review itself — 17 ranked findings with citations |
| `randestate/audits/2026-10-05-handoff-api-designer-to-backend-engineer.md` | This file |

Everything else in this section is a *proposal*, not an applied change.

## Verified

The app was booted with SQLite in-memory and requests dispatched in-process through the real HTTP kernel (middleware stack, router, form requests, exception handler). Read-only; no source touched.

```
$ DB_CONNECTION=sqlite DB_DATABASE=":memory:" CACHE_STORE=array SESSION_DRIVER=array \
  QUEUE_CONNECTION=sync MAIL_MAILER=array APP_ENV=testing php artisan tinker --execute '...'
```

Pagination envelope:
```
STATUS: 200
TOP-LEVEL KEYS: data, links, meta
META KEYS: current_page, from, last_page, links, path, per_page, to, total
LINKS KEYS: first, last, prev, next
META: {"current_page":1,"from":1,"last_page":2,"path":"http://localhost/api/properties","per_page":2,"to":2,"total":3}
META.LINKS[0]: {"url":null,"label":"&laquo; Previous","page":null,"active":false}
```

404 shapes, **debug on (the repo's own `.env:4`)**:
```
GET /api/properties/<unpublished> -> 404
{"message":"", "exception":"Symfony\\Component\\HttpKernel\\Exception\\NotFoundHttpException",
 "file":"/home/admin/AGY/randestate/backend/vendor/laravel/framework/src/Illuminate/Foundation/Application.php",
 "line":1445, "trace":[ …40 frames… ]}
```
(the trace includes `{ "file":".../app/Http/Controllers/Api/PropertyController.php", "line":87, "function":"abort_unless" }`)

404 shapes, `APP_DEBUG=false`:
```
GET /api/properties/unknown-slug-xyz -> 404  {"message":"No query results for model [App\\Models\\Property] unknown-slug-xyz"}
GET /api/properties/<unpublished>     -> 404  {"message":""}
GET /api/properties/nope/extra        -> 404  {"message":"The route api/properties/nope/extra could not be found."}
```

422 shapes, all four lead endpoints:
```
POST /api/contacts          422  {"message":"The first name field is required. (and 4 more errors)","errors":{"first_name":["The first name field is required."],"last_name":[…],"email":[…],"subject":[…],"message":[…]}}
POST /api/newsletter        422  {"message":"The email field must be a valid email address.","errors":{"email":["The email field must be a valid email address."]}}
POST /api/entrustments      422  {"message":"The first name field is required. (and 5 more errors)","errors":{"first_name":[…],"last_name":[…],"email":[…],"location":[…],"description":[…],"service_type":[…]}}
POST /api/property-requests 422  {"message":"The max_price value must be greater than or equal to min_price.","errors":{"max_price":["The max_price value must be greater than or equal to min_price."]}}
```

Price overflow past the column width:
```
@@@ decimal(12,2) column type: "numeric"
@@@ POST min_price=99999999999  (11 nines) -> 201 {"message":"Property request received."}
@@@ stored value: "99999999999.00"
@@@ POST min_price=999999999999 (12 nines) -> 422 (rule catches it)
```

Silent-failure modes:
```
GET /api/properties?sort=bogus    -> 200 (ordered by newest, total unchanged, no signal)
GET /api/properties?price_min=1   -> 200 (param ignored, total unchanged)
GET /api/properties?bedrooms=3    -> 200 (param ignored, total unchanged)
GET /api/properties?governorate_id=1&directorate_id=2  (mismatched pair) -> 200 {"data":[],"total":0}
GET /api/properties?page=99       -> 200 {"data":[], "meta":{"current_page":99,"last_page":1,"from":null,"to":null}}
```

Rate limiting:
```
attempt 10 -> 201  headers={"x-ratelimit-limit":"10","x-ratelimit-remaining":"0","access-control-allow-origin":"*"}
attempt 11 -> 429  {"message":"Too Many Attempts."}
  headers={"retry-after":"3600","x-ratelimit-limit":"10","x-ratelimit-remaining":"0","x-ratelimit-reset":"…","access-control-allow-origin":"*"}
  (no access-control-expose-headers — browser JS cannot read any of these)
@@@ CORS paths=["api\/*","sanctum\/csrf-cookie"] allowed_origins=["*"] exposed=[] max_age=0
```

Empty site-settings table:
```
### site-settings with table emptied: GET /api/site-settings -> 200 []
```

Schema/supporting greps:
```
$ grep -rn "trustProxies|trustHosts" bootstrap/ app/Providers/      -> (none found)
$ grep -rin "idempot|idempotency-key" --include=*.php app/ routes/ bootstrap/ tests/
   -> only 2 comments + 4 seeder-test method names; no Idempotency-Key handling
$ grep -rn "fullText|FULLTEXT|views_count" database/migrations/
   -> only the column definition; no FULLTEXT, no index on views_count
$ grep -rin "etag|cache_control|setEtag" app/ routes/ bootstrap/      -> (no matches)
$ grep -rn "api/v1|prefix|withVersion" routes/ bootstrap/             -> (no versioning)
$ grep -rin "captcha|honeypot|recaptcha|turnstile" app/ routes/ config/ -> (no spam defence)
$ grep -rn "withoutWrapping|::wrap(|ResourceCollection" app/ bootstrap/ config/ routes/
   -> only `use …AnonymousResourceCollection` import lines; no custom collection
```

**Not run:** the 64-test suite. That claim is the owner's, not mine. I verified response shapes by direct in-process dispatch instead.

## Not done / do not redo

**Deliberately not done:**
- **No fixes applied.** The task said "do not edit any files". All four blocking items below are unfixed and are yours to implement.
- **No MySQL verification.** Unreachable from here. Every result is SQLite in-memory. This matters for two specific items (the decimal overflow, and `orderBy('name_ar')` collation) — see Open questions.
- **No performance measurement.** I read the query plans' *inputs* (index list, `LIKE '%…%'` shape) but ran no `EXPLAIN` and made no timing claims.
- **No new tests.** Adding a boundary test for finding 3 is the cheapest way to stop SQLite hiding it again, but writing it is a code change.
- **No OpenAPI/Scribe schema.** Worth generating, but it is a dependency change, which `AGENTS.md` requires approval for.

**Do not redo:**
- **The 422 error handler does not need per-endpoint work.** All four lead endpoints return `field → string[]`, including the `after()` cross-field hook, because it writes through the same `MessageBag` (`StorePropertyRequestRequest.php:59`). One handler covers all four. Don't write four.
- **`/api/properties/featured` is not paginated and has no `meta`** — that's `->limit(6)->get()` (`PropertyController.php:79`), not an oversight in the resource. Don't go looking for a missing `paginate()`.
- **The `sort` allow-list is correct and already regression-tested.** `tests/Feature/PropertyApiTest.php:109-132` guards the real hazard (`orderBy('-price')` emitting a literal `"-price"` identifier, which is arbitrary on SQLite and `Unknown column` on MySQL). The problem is only that the list is `private` and never exposed, and unknown keys fall back silently. Do not rewrite the allow-list; add `Rule::in()` and publish the keys.
- **CORS is fine.** Do not add `config/cors.php` hoping to fix cross-origin calls — `allowed_origins: ["*"]` on `api/*` is already in effect from the framework defaults. The only defect is `exposed_headers: []`.
- **`LIKE` wildcard escaping is already handled** (`Property.php:132`). Don't add escaping there again.
- **`sort`, search scoping and pagination tie-breaking were reviewed and found sound.** Findings are additive gaps (facets, relevance sort, cursor paging), not defects to repair.

**Open questions for Backend Engineering:**
1. **Is `min_price=99999999999` expected to succeed?** It validates (`StorePropertyRequestRequest.php:23`) but cannot fit `decimal(12,2)` (`2026_10_01_000800:19-20`, 10 integer digits). Either the rule should cap at `9999999999` or the column should widen. Needs an owner's answer — I cannot tell which the business wants.
2. **What does "out of range" actually do on your MySQL?** I inferred error 1264 → `QueryException` → 500. If your `sql_mode` differs, the failure mode differs. One request against a real MySQL settles it, and it is the single highest-value unverified claim in the review.
3. **What is `APP_DEBUG` in the deployed environment?** `.env:4` here is `true`. If that file is what ships, the leak is live; if not, the fix is only the `render()` override.
4. **Is there a load balancer or CDN in front of this?** No `trustProxies()` is configured and `TrustProxies::$proxies` defaults to null, so `$request->ip()` is the proxy's address. If yes, the `leads` limiter is effectively 10/hour site-wide and needs fixing before launch.
5. **Do leads need to reference a listing?** No `property_id` column exists on `property_requests` or `entrustments`, and no request accepts one. This is a product decision, not a technical one — routing it to `product-analyst` in parallel would unblock the frontend detail page.

## Evidence

Every claim in the review carries a `file:line` citation or a command output block. Files cited and their roles:

- `backend/routes/api.php:20-37` — route table; no auth middleware anywhere
- `backend/bootstrap/app.php:15-17` (`throttleApi` only), `:18-21` (`shouldRenderJsonWhen` only, no `render()`)
- `.env:4` (`APP_DEBUG=true`), `.env:40` (`CACHE_STORE=database`)
- `backend/app/Providers/AppServiceProvider.php:35-41` — both limiters keyed on IP
- `backend/app/Http/Controllers/Api/PropertyController.php:23-31` (`SORTS`), `:35-46` (rules), `:44` (`sort` unvalidated), `:49` (silent fallback), `:45` (`per_page` max 60), `:61` (eager loads), `:65` (tie-breaker), `:66-67` (paginate + withQueryString), `:69`/`:82` (collections), `:79` (`limit(6)`), `:87` (`abort_unless` → 404 with empty message), `:89` (`increment('views_count')`), `:91`
- `backend/app/Http/Controllers/Api/LocationController.php:20,27,31,32,35,40-42`
- `backend/app/Http/Controllers/Api/SiteSettingController.php:13-16`
- `backend/app/Http/Controllers/Api/LeadController.php:20,22,31,33,38,40,45,47`
- `backend/app/Http/Resources/PropertyResource.php:19-41` (`description`:23, `images`:29, `created_at`:39)
- `backend/app/Http/Resources/GovernorateResource.php:19-24`, `DirectorateResource.php:19-24`, `PropertyTypeResource.php:19-23`
- `backend/app/Http/Requests/StorePropertyRequestRequest.php:23-24` (max), `:39-47` (`after()`), `:59` (`errors()->add`)
- `backend/app/Http/Requests/StoreEntrustmentRequest.php:15-27`, `StoreContactRequest.php:14-21`, `SubscribeNewsletterRequest.php:15-24`
- `backend/app/Models/Property.php:38-50` (slug hook), `:53-56` (route key), `:62-65` (`image_url`), `:70-75` (`galleryUrls`), `:27` (`decimal:2` cast), `:110-119` (scopes), `:126-142` (`search`)
- `backend/app/Models/SiteSetting.php:14-17`, `PropertyRequest.php:15-27`, `Entrustment.php:13-16`
- `backend/database/seeders/SiteSettingSeeder.php:13-19`
- `backend/database/migrations/2026_10_01_000100_create_governorates_table.php:14` (`name_en` nullable)
- `…000200_create_directorates_table.php:15,18` (`name_en` nullable; good composite index)
- `…000300_create_property_types_table.php:14,15`
- `…000400_create_properties_table.php:15` (`longText` description), `:19-20` (bedrooms/bathrooms), `:37` (`views_count`), `:42-47` (index list — no `views_count`)
- `…000700_create_entrustments_table.php:11-24`, `…000800_create_property_requests_table.php:11-26` (no `property_id`)
- `…000900_create_site_settings_table.php:13,14` (unique key, `text NOT NULL`)
- `backend/tests/Feature/PropertyApiTest.php:53,109-132,182,186-202,243,246,249-261`
- `backend/tests/Feature/PropertyRequestValidationTest.php:42-60`
- `backend/tests/Feature/LocationApiTest.php:29-47`
- `backend/tests/Feature/LeadApiTest.php:60-66`
- `backend/tests/Feature/SiteSettingApiTest.php:32-37`

Vendor (`backend/vendor/laravel/framework/`) — framework defaults the app inherits:
- `config/cors.php` — `exposed_headers => []`, `allowed_origins => ['*']`
- `src/Illuminate/Foundation/Bootstrap/LoadConfiguration.php:204-213` — merges framework config when the app has no file
- `src/Illuminate/Foundation/Exceptions/Handler.php:773` (`ModelNotFoundException` → `NotFoundHttpException($e->getMessage())`), `:908-914` (`invalidJson`), `:1118-1126` (`prepareJsonResponse`), `:1134-1145` (`convertExceptionToArray`; debug branch at `:1136-1141`)
- `src/Illuminate/Validation/ValidationException.php:30` (`status = 422`), `:85-102` (`summarize`), `:109-112` (`errors`)
- `src/Illuminate/Database/Eloquent/ModelNotFoundException.php:42-47` (message construction)
- `src/Illuminate/Http/Resources/Json/JsonResource.php:52` (`$wrap = 'data'`)
- `src/Illuminate/Http/Resources/Json/PaginatedResourceResponse.php:17-28,50-98`
- `src/Illuminate/Http/Resources/Json/ResourceResponse.php:60-73,110-113`
- `src/Illuminate/Pagination/LengthAwarePaginator.php:113-139` (`linkCollection`), `:206-223` (`toArray`)
- `src/Illuminate/Http/Middleware/TrustProxies.php:15` (`protected $proxies;` = null)

## Work outside my department

Findings I own but did not fix, listed here so nothing is lost if this handoff is read alone:

| Sev | Finding | Likely owner |
|---|---|---|
| Blocker | `APP_DEBUG=true` leaks stack traces (`​.env:4`, `bootstrap/app.php:18-21`) | devops-engineer (env) + backend-engineer (`render()` override) |
| Blocker | 404 bodies inconsistent; one leaks the Eloquent class (`PropertyController.php:87`, vendor `Handler.php:773`) | backend-engineer |
| Blocker | `min_price`/`max_price` ceiling exceeds `decimal(12,2)` (`StorePropertyRequestRequest.php:23-24`) | backend-engineer + data-engineer (column width) |
| High | No error `code` anywhere | backend-engineer |
| High | Success envelope not uniform (5 of 11 endpoints unwrapped) | backend-engineer |
| High | List payload ships `longText` description + full gallery, no field selection | backend-engineer |
| High | `sort` and unknown params fail silently (`PropertyController.php:44,49`) | backend-engineer |
| High | No `trustProxies()`, `exposed_headers: []` → limiter misfires behind LB, 429 unreadable from JS | devops-engineer (proxies) + backend-engineer (CORS header) |
| Medium | No idempotency on 3 of 4 lead POSTs | backend-engineer |
| Medium | `page > last_page` → contradictory meta | backend-engineer |
| Medium | `search` is unindexable `LIKE` scan incl. `longText`; no relevance; ignores location names | backend-engineer + data-engineer (FULLTEXT) |
| Medium | `views_count` incremented per GET, unindexed, feeds `sort=popular` | backend-engineer + data-engineer |
| Medium | Missing facets, `bedrooms`/`bathrooms` filters, unfiltered total, related listings | backend-engineer (needs product-analyst sign-off on scope) |
| Medium | No lead→listing linkage | product-analyst (decision), then data-engineer + backend-engineer |
| Medium | No spam defence on 4 open write endpoints | security-expert (threat model), then backend-engineer |
| Medium | No versioning policy | me (`api-designer`) — but needs an owner decision first, and it is cheapest to settle now while there are zero clients |
| Low | No ETag/`Cache-Control` on read endpoints | backend-engineer |

Nothing in this list is cross-department in a way that needs a second handoff document. The one decision that unblocks the most work — lead→listing linkage — is `product-analyst`'s, and it should be asked in parallel with the frontend build rather than after it.
