# Security audit — public lead endpoints after the DLS cadastral rework

**Date:** 2026-10-13 · **Agent:** security-expert
**Scope:** `POST /api/entrustments`, `POST /api/property-requests` and their
FormRequests, `App\Support\DlsCascade`, the `Entrustment`/`PropertyRequest`
models, and the `throttle:leads` middleware on those routes.
**Mode:** read-only. **No project file was edited.** Verification used a
throwaway PHPUnit probe written to `/tmp/opencode/` (outside the repo), run
against the app's in-memory SQLite test DB.
**Threat model:** unauthenticated internet actor → two public write endpoints →
stored lead rows visible to Filament admin staff. Valuable data = the integrity
of the lead rows and the availability of the lead forms. There is no read-back
of leads and no per-user authority, so IDOR/authz is not applicable here.

---

## Summary — findings, worst first

| # | Severity | Finding | Location | Status |
|---|----------|---------|----------|--------|
| 1 | **Low** | `property_type_id` has `exists` but no type rule, so a JSON **array** passes validation and reaches the insert; the bind throws `QueryException: Array to string conversion` → **unauthenticated 500 on both lead endpoints** | `StoreEntrustmentRequest.php:22`, `StorePropertyRequestRequest.php:22` | **Verified** (reproduced over HTTP) |
| 2 | **Low** | Lead limiter is keyed on `$request->ip()` with `TRUSTED_PROXIES` empty; behind a proxy every client shares one bucket (site-wide lead DoS), and if an operator sets `TRUSTED_PROXIES='*'` the limit is bypassable via `X-Forwarded-For` | `AppServiceProvider.php:39-41`, `bootstrap/app.php:41-46`, `routes/api.php:40-43` | Config **verified**; impact conditional on deployment (operator). Pre-existing, already tracked |
| 3 | **Info** | `DlsCascade` returns distinct `dls_mismatch` / success outcomes, a registry enumeration oracle | `DlsCascade.php:29-75` | **Verified** code; no incremental exposure (registry is public via `/api/dls/*`) |

**No Critical or High severity finding.** The two things this rework was meant to
guarantee — that a client cannot persist a place name that disagrees with its
codes, and that `service_type` cannot be spoofed — **hold** (verified in
"Checked, found nothing" below).

---

## Detail

### 1. Untyped `property_type_id` → unauthenticated HTTP 500 (Low)

**Location**
- `backend/app/Http/Requests/StoreEntrustmentRequest.php:22` —
  `'property_type_id' => ['nullable', Rule::exists('property_types', 'id')]`
- `backend/app/Http/Requests/StorePropertyRequestRequest.php:22` — identical

**Why it is a bug (not a style nit).** Laravel's `exists` rule *supports arrays*:
`Illuminate\Validation\Concerns\ValidatesAttributes::validateExists()` branches on
`is_array($value)` and runs a `whereIn` count
(`vendor/laravel/framework/.../ValidatesAttributes.php:1046-1054, 1079-1081`). So
`property_type_id: [<existing id>]` **passes validation**. Every other id-ish
field on these forms is protected by an explicit `integer` rule
(`governorate_id`, `village_code`, `basin_number`); `property_type_id` is the
only one that is not. The array then flows through `validated()` into
`Entrustment::create(...)` / `PropertyRequest::create(...)`
(`LeadController.php:41,48`) and is bound as a column value.

**Concrete path.** An anonymous client POSTs a JSON array where a scalar is
expected.

**Reproduction** (throwaway probe, `/tmp/opencode/LeadProbeTest.php`, run with
`vendor/bin/phpunit --bootstrap vendor/autoload.php`; in-memory SQLite):

```
POST /api/entrustments   Content-Type: application/json
{ "first_name":"A","last_name":"B","email":"a@b.com","description":"x",
  "governorate_id":<valid>,"dls_district":"اراضي عمان",
  "village_code":1234,"basin_number":7,
  "property_type_id":[<valid property_type id>] }
→ 500  {"message":"خطأ في الخادم."}

POST /api/property-requests
{ "first_name":"A","last_name":"B","email":"e@f.com",
  "property_type_id":[<valid id>] }
→ 500  {"message":"خطأ في الخادم."}
```

Captured server-side exception (`withoutExceptionHandling()`):

```
Illuminate\Database\QueryException :: Array to string conversion
(Connection: sqlite, Database: :memory:,
 SQL: insert into "entrustments" ("first_name", "last_name", "email",
 "property_type_id", ... )
```

`Entrustment::count()` after the failed request = **0** — the row is not written,
so this is not a data-corruption or partial-write bug.

Also confirmed: `property_type_id: []` (empty array) returns 500 too, because
`validateExists` treats an empty array as "expected 0" and passes
(`ValidatesAttributes.php:1046-1050`). A non-existent scalar id is correctly
rejected with 422 — the array path is the only hole.

**Impact.** Unauthenticated, reliably reproducible 500 from a well-formed
request. No confidentiality or integrity loss: the response body is sanitised to
the localised `api.server_error` string (`bootstrap/app.php:78-84`) and no row is
inserted. The residual impact is robustness — a full `QueryException` (SQL +
stack) is written to the log via `report($e)` on every attempt, which inflates
error logs and can trip alerting. The `leads` limiter (10/hour/IP, reproduced:
`201×10, then 429`) caps the rate, so this is not a meaningful DoS by itself.
Rated Low on honesty, not to be dismissive: it is a one-word omission on a
public, unauthenticated endpoint and the cheapest fix in this report.

**Recommended fix.** Add `'integer'` to both rules so a non-scalar is rejected at
the boundary:

```php
'property_type_id' => ['nullable', 'integer', Rule::exists('property_types', 'id')],
```

This holds because `integer` rejects arrays before `exists` runs — the same
mechanism already protecting `governorate_id` (verified: `governorate_id: [...]`
→ 422). Prefer adding the type rule to *both* request classes; there is no shared
helper to fix once.

---

### 2. Lead rate limiting: IP-only keying with unresolved proxy trust (Low, conditional)

**Location**
- `backend/app/Providers/AppServiceProvider.php:39-41` —
  `RateLimiter::for('leads', fn (Request $r) => Limit::perHour(10)->by($r->ip()))`
- `backend/routes/api.php:40-43` — both reworked routes carry
  `->middleware('throttle:leads')` (verified present)
- `backend/bootstrap/app.php:41-46` — `TRUSTED_PROXIES` is read from env and
  defaults to **empty** (`trustProxies(at: null)`); the working `.env` sets no
  `TRUSTED_PROXIES` (verified: grep returned nothing)

**What is verified.** The limiter is genuinely applied to both routes and works:
firing 10 `POST /api/entrustments` returned `201` ten times and `429` on the
eleventh. The four lead routes (`contacts`, `newsletter`, `entrustments`,
`property-requests`) share one `leads`+IP bucket, so consuming it on one endpoint
exhausts all four.

**What is inferred / conditional.** Because trust-proxies defaults to empty,
`$request->ip()` is the direct socket address. Two deployment outcomes, neither
resolvable from the repo:
- Behind a reverse proxy/LB without `TRUSTED_PROXIES` configured, every visitor
  appears as the proxy IP → a single actor's 10 requests exhaust lead capture for
  the whole site (availability).
- If the operator sets `TRUSTED_PROXIES='*'` (as the comment at
  `bootstrap/app.php:39-40` invites), `X-Forwarded-For` becomes attacker-
  controlled → the 10/hour limit is bypassed by rotating the header.

**Status.** This is **pre-existing and already tracked** — the prior web audit
(`audits/2026-10-10-security-expert-web-audit.md`, handed to Front Office) and
the API-designer review (`audits/2026-10-13-api-designer-...:20`) both flag it.
The rework neither introduces nor worsens it. Reporting it here only to answer
question 4 with a citation; do not re-file.

**Recommended fix (owner: devops-engineer / operator).** Set explicit proxy
CIDRs in the production environment and never `'*'`. If abuse pressure persists,
key the limiter on a composite (`ip` + normalised `email`/`phone`) so a shared
NAT bucket does not take the whole site down and a single IP cannot spray the
form.

---

### 3. DLS cascade validation is a registry enumeration oracle (Informational)

**Location:** `DlsCascade.php:29-75` returns `api.dls_mismatch` for a code that
does not belong to its parent and `api.dls_incomplete` for a missing parent
(`lang/en/api.php:32-33`), while a valid combination returns `201`.

**Impact:** an attacker can probe the existence of `(governorate, district,
village_code, basin_number)` tuples. **Not reportable for exposure** — the
`dls_locations` registry is already fully public and unauthenticated through
`GET /api/dls/{districts,villages,basins}` (`routes/api.php:22-24`), so the
oracle reveals nothing that cannot be downloaded directly. Listed only so the
next reader does not mistake it for a leak. The messages are static strings and
interpolate no submitted value (`lang/en/api.php:32-33`).

---

## Checked, found nothing (explicit)

Each of these was tested or read directly; "clean" is asserted on evidence, not
by absence of searching.

- **Name injection / mass assignment is closed (answers Q1).** `village`,
  `basin`, `location` and `neighborhood` are **not** in either request's rules
  (`StoreEntrustmentRequest.php:17-32`, `StorePropertyRequestRequest.php:17-36`).
  Laravel's `validated()` returns only rule keys, so client-supplied names never
  reach `create()`; the server overwrites `dls_district`/`village`/`basin` from
  `dls_locations` in `DlsCascade::withNames()` (`DlsCascade.php:84-124`).
  Reproduced: posting `village:"HACKED-VILLAGE"`, `basin:"HACKED-BASIN"`,
  `location:"HACKED-LOCATION"` stored `village='الجيزة'`, `basin='الحوض الأول'`,
  `location=NULL`. The `$fillable` entries for these names
  (`Entrustment.php:13-17`, `PropertyRequest.php:15-20`) are populated only by
  the server-side resolver.
- **`withNames` cannot persist a name inconsistent with its codes.** Validation
  (`DlsCascade::validate`) and name resolution (`withNames`) use the same
  `query()` predicate (`DlsCascade.php:129-136`), and names are only set when the
  corresponding code is filled. A code that has no matching parent row fails
  validation before the controller runs.
- **`service_type` forcing is watertight (answers Q2).** `service_type` is not a
  rule, so `validated()` drops it; the union
  `withNames($request->validated()) + ['service_type' => 'sell']`
  (`LeadController.php:41`) therefore always yields `'sell'`. Reproduced:
  posting `service_type:'rent'` stored `'sell'`; existing test
  `LeadApiTest.php:161-183`. The DB column is `enum('rent','sell')` anyway.
  *Hardening note:* the `+` union keeps the **left** operand, so if a future
  change ever adds a `service_type` rule this silently inverts to "client wins".
  Prefer assigning after the merge (e.g. `[...$validated, 'service_type'=>'sell']`)
  or marking it `prohibited`. Not a current vulnerability.
- **Unbounded `village_code`/`basin_number` are not exploitable (answers Q3).**
  Neither has a `max` (`StoreEntrustmentRequest.php:27-28`), but each is gated by
  an existence check against `dls_locations` (`DlsCascade.php:66-74`), whose
  columns are `unsignedInteger`. A value outside `0..4294967295` can never match,
  so it can never be inserted. Reproduced: `village_code: 99999999999` → **422**
  (not 500, no overflow). `size`/`min_size`/`max_size` carry `max:10000000`;
  `min_price`/`max_price` carry the `decimal(12,2)` ceiling
  (`StorePropertyRequestRequest.php:31-34`), enforced by test
  `ApiErrorContractTest.php:92-114`.
- **`governorate_id` array is rejected.** Explicit `integer` rule on both
  requests (`StoreEntrustmentRequest.php:25`, `StorePropertyRequestRequest.php:25`);
  reproduced `governorate_id:[id]` → **422**.
- **Error-message leakage is closed (answers Q4).** The 500 body above is the
  sanitised `api.server_error` string; `bootstrap/app.php:64-84` keeps 404/429/500
  to `{message}` and never passes a stack trace even with `APP_DEBUG=true`
  (confirmed `backend/.env:4`). Validation responses are static localised strings.
- **No stored XSS in the lead admin tables.** `Entrustment`/`PropertyRequest`
  fields are rendered with Filament `TextColumn` and no `->html()`/raw output
  (`EntrustmentsTable.php:16-34`, `PropertyRequestsTable.php:16-34`); grep for
  `html()|HtmlColumn|raw` across both resources returned nothing. Client-
  controlled `plot_number`/`description`/`message` are escaped by the default
  column renderer.
- **Live trait on the two routes:** verified both routes carry `throttle:leads`
  (`routes/api.php:40-43`) and it returns 429 after 10 (see finding 2).

---

## Answers to the four questions

1. **Can a client inject/persist a name inconsistent with its codes, or
   mass-assign an unruled field?** No — verified. `validated()` drops unruled
   keys; names are resolved from `dls_locations` server-side; requests posting
   `village`/`basin`/`location` stored the registry values (finding 1's section,
   "Checked, found nothing").
2. **Is the forced `service_type` watertight?** Yes — verified. Not a rule, so
   the client value is dropped and `'sell'` is forced; DB enum is a second gate.
3. **Any validation gap allowing abuse / exhaustion / pollution?** One: the
   untyped `property_type_id` (finding 1, a 500, no pollution). Unbounded
   integers and non-existent codes are gated by existence checks (422). No query
   or command injection — all DLS access is Eloquent parameter binding.
4. **Rate limiting and error leakage?** The limiter is applied to both routes and
   works (finding 2 for the deployment caveat). Error bodies are sanitised; no
   stack/SQL reaches the client.

---

## Method / evidence index

- Read: `LeadController.php`, both FormRequests, `DlsCascade.php`, both models,
  both lead-table migrations and the DLS migrations, `routes/api.php`,
  `AppServiceProvider.php`, `bootstrap/app.php`, `bootstrap/app.php` exception
  renderer, `LeadApiTest.php`, `PropertyRequestValidationTest.php`,
  `ApiErrorContractTest.php`, both Filament lead tables.
- Framework behaviour confirmed in `vendor/laravel/framework/.../ValidatesAttributes.php:1035-1082`.
- Runtime verification: `/tmp/opencode/LeadProbeTest.php` and
  `/tmp/opencode/LeadProbe2Test.php` (throwaway, not in the repo), run with
  `vendor/bin/phpunit --bootstrap vendor/autoload.php <file>` against in-memory
  SQLite. Outputs are quoted verbatim above.

## Handoff

Fix for finding 1 owned by **backend-engineer** →
`audits/2026-10-13-handoff-security-expert-to-backend-engineer.md`.
Finding 2 (proxy/limiter config) is owned by **devops-engineer/operator** and is
**already tracked** from the 2026-10-10 audit; not re-filed.
