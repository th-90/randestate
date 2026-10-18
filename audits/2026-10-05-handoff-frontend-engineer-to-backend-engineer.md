# Handoff — frontend-engineer → backend-engineer

**Task:** A read-only architecture review of the randestate React frontend surfaced two backend-owned defects; the frontend fixes it also found are written up for the frontend team, not handed over here.
**State:** `done` (review complete; the two items below are unfixed and owned by backend)

## Changed

None. This task was explicitly read-only — no source file was edited. The only new artifacts are this file and `audits/2026-10-05-frontend-engineer-review.md`.

## Verified

Route order — `properties/featured` shadows any property whose slug is `featured`:

```
$ grep -n "properties/featured\|properties/{property}" backend/routes/api.php
26:Route::get('properties/featured', [PropertyController::class, 'featured']);
27:Route::get('properties/{property}', [PropertyController::class, 'show'])
28:    ->where('property', '[a-z0-9\-]+');

$ grep -n "Str::slug\|'property'" backend/app/Models/Property.php
40:                $base = Str::slug($this->title) ?: 'property';
```

Locale and throttle:

```
$ grep -n "'locale'" backend/config/app.php
81:    'locale' => env('APP_LOCALE', 'en'),
$ grep -n "RateLimiter::for('leads'\|perHour" backend/app/Providers/AppServiceProvider.php
39:        RateLimiter::for('leads', function (Request $request) {
40:            return Limit::perHour(10)->by($request->ip());
```

Live messages a public Arabic user currently receives (temporary seeded SQLite in `/tmp/opencode`, `php artisan serve`, `curl`):

```
$ curl -X POST … -H 'Accept: application/json' -d '{}' /api/contacts
{"message":"The first name field is required. (and 4 more errors)","errors":{"first_name":["The first name field is required."],…}}

$ (11th lead POST within the hour)
HTTP/1.1 429 Too Many Requests
Retry-After: 3599
{"message":"Too many requests. Please try again later."}
```

Note the frontend confirmed `Retry-After` is readable same-origin through the Vite proxy (`vite.config.ts:5`), so a countdown is implementable client-side once the message itself is localised.

## Not done / do not redo

**Deliberately not done:**
- No route, locale, or message change was made — read-only scope, and the locale change has a product decision attached (below).
- The frontend-side fixes (unwrap the `{data}` envelope in `api.ts`, `apply()` dropping value-`1` filters, error boundary, error announcements, fetching indicator, page clamp) are all in `audits/2026-10-05-frontend-engineer-review.md` with fix instructions. They are frontend files — not this department's to pick up.

**Do not redo:**
- The API envelope mismatch is already fully documented by api-designer: `audits/2026-10-05-api-designer-public-api-contract.md:258-266` (shape table, incl. `{data:{…}}` for `{slug}` at `:261`) and `:268`. The frontend simply did not implement it. Do not re-audit the contract shapes.
- English validation messages are already flagged as contract Finding 4 (`…api-designer…md:253`: "cannot … localise by key … branch on `rule` rather than on English text"). This handoff adds only the *live* evidence above and the frontend impact (five English sentences under Arabic labels), not a new finding.
- The 404 body leaking `ModelNotFoundException` is already in the contract review (`:223-229`). The frontend displays only a generic Arabic error for it (`PropertyDetail.tsx:15-25`), so there is no client-side action.

**New backend items (not in the contract review):**
1. **Slug `featured` should be reserved or the route constrained.** `Str::slug('Featured')` yields `featured`, which `routes/api.php:26` claims before the detail route — the listing becomes unreachable as a detail page, and the frontend's property/featured query keys collide on it. Grep of the contract review finds no "shadow"/route-order note, so this is new. Options: exclude `featured` in the slug hook (`Property.php:40`), or constrain `{property}` — your call, it is a one-line class of fix.
2. **Localisation decision for public-API messages.** `APP_LOCALE=en` keeps Filament admin English but ships English 422/429 copy to Arabic end users. Likely the right shape is localised messages on the *public* routes only — flagging the decision, not prescribing it.

**Open questions for backend-engineer:**
- Is the 10-leads/hour shared budget (`AppServiceProvider.php:39-40`, shared by all four POSTs *and* the footer newsletter) intentional for the newsletter too? If yes, the frontend will build the 429 countdown around a 3599-second `Retry-After`; if no, newsletter wants its own bucket.
- Should `featured` reserve its slug retroactively (backfill check: does any existing row already hold it?), or is a route-constraint fix safer for existing data?

## Evidence

- Wrapper shapes and error bodies: exact `curl` commands and outputs are quoted inline in Verified and in the review file (`audits/2026-10-05-frontend-engineer-review.md`, finding 1 and finding 3).
- Repo DB note: `backend/database/database.sqlite` contains only framework tables (`sqlite_master` query → `cache, job_batches, password_reset_tokens, cache_locks, jobs, sessions, failed_jobs, migrations, users`), so the backend was booted against a throwaway migrated+seeded DB in `/tmp/opencode` — the repo's database file was not modified.
- Frontend impact of items above: cited per line in the review file, findings 1, 3, 9.
