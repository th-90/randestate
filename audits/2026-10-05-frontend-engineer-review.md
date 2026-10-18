# Frontend architecture & state review — randestate

**Agent:** frontend-engineer · **Date:** 2026-10-05 · **Mode:** read-only (no files edited)
**Scope:** every file under `frontend/src/`, plus `vite.config.ts`, `tsconfig.json`, `package.json`, `index.html`.
**Stack as given:** React 19, react-router-dom 7, @tanstack/react-query 5, Tailwind v4 (CSS-first), Vite 8, TS 7 strict.

---

## Summary

| # | Severity | Finding | Location | Status |
|---|----------|---------|----------|--------|
| 1 | **Critical** | Four API endpoints return a `{data: …}` wrapper the client never unwraps → render-time crash blanks out 4 of 6 pages (`/properties`, `/properties/:slug`, `/entrust`, `/request`) | `src/lib/api.ts:116,138-156` → `FilterBar.tsx:73`, `Gallery.tsx:13`, `Entrust.tsx:118`, `PropertyRequest.tsx:112` | Verified (live API + code trace) |
| 2 | **High** | `apply()` drops **any** filter whose value is `1`, not just `page=1` → selecting the id-1 governorate/type or price `1` silently vanishes; can also emit a stale `directorate_id` with no `governorate_id` | `src/pages/Listings.tsx:38` | Verified (executed the exact logic) |
| 3 | **Medium** | English server messages (422 field errors, 429, 500) rendered verbatim under Arabic labels; `Retry-After` header exists but is never read | `LeadForm.tsx:30,33`, `api.ts:111`, `Footer.tsx:24` vs `vite.config.ts:5` | Verified (live 422/429 bodies) |
| 4 | **Medium** | Field errors are neither announced nor focused on submit, and there is **no error boundary anywhere** — any render error unmounts the whole app | `LeadForm.tsx:69-73,18-38`; `main.tsx:12-16`, `App.tsx:33-55` | Verified (grep + code) |
| 5 | **Medium** | No fetch feedback during filter/page changes: `placeholderData` shows stale results with `isLoading=false`, `isFetching` never used; the `aria-live` region stays silent | `queries.ts:18`, `Listings.tsx:46,54-55` | Verified (code trace, v5 semantics) |
| 6 | **Medium-low** | `?page` beyond the last page → "N نتيجة" with an empty grid; when `last_page=1` the pagination hides, leaving a UI dead end | `Listings.tsx:70-84`, `Pagination.tsx:11` | Verified (live API returns `current_page:999`, `data:[]`) |
| 7 | **Low-medium** | `FilterBar` draft state never resyncs from the URL (no effect anywhere), and directorate options come from the *applied* governorate, not the draft | `FilterBar.tsx:26,23` | Verified (grep: no `useEffect` in `src/`); live impact currently masked — see detail |
| 8 | **Low** | Footer newsletter bypasses the shared `useLeadSubmit` and relies on `required` alone | `Footer.tsx:13-26,71` | Verified (code) |
| 9 | **Low** | Query-key collision surface `['properties', slug]` vs `['properties', 'featured']` + backend route shadowing: slug `featured` unreachable as a detail page | `queries.ts:6-7`, backend `routes/api.php:26-28` | Verified (route order + slug hook) |
| 10 | **Low** | `.num { direction: ltr }` wraps strings that embed Arabic units ("٢٥٠٬٠٠٠ د.أ") → visual reading order flips for RTL readers; number inputs also misalign vs RTL neighbours | `index.css:44-51`, `format.ts:11-17`, `PropertyCard.tsx:64-65` | Reasoned from UAX#9, **not** visually rendered |
| 11 | **Low** | Gallery uses `role="tablist"/"tab"` with no tabpanel/arrow-key support; every image shares one alt; stale `index` vs clamped display | `Gallery.tsx:55-66,21`, `PropertyDetail.tsx:50` | Verified (code) |
| 12 | **Low** | Perf notes: `retry:1` retries 4xx; all routes eagerly imported; every page number rendered unwindowed; 1.8 MB sourcemap shipped in `dist` | `App.tsx:15,40-48`, `Pagination.tsx:15`, `vite.config.ts:22` | Verified (measurement + code) |

**Related reviews:** an independent `accessibility-specialist` audit of the same tree landed alongside this one (`audits/2026-10-05-accessibility-specialist-frontend.md`, plus its handoff). Overlap is deliberate but narrow: my #4 (field errors not announced) is its #1, my #10's fix is its `:408` recommendation, and my #8 touches its Footer items — those three are covered there in more detail (contrast, `autocomplete`, `document.title` are theirs alone and not repeated here). Neither report found the other's critical gap: that audit is static-only (no browser, per its method table) and missed #1; this one is architecture-focused and does not do contrast maths.

**Claim contradiction, stated plainly:** the brief says the app "was verified end-to-end against a seeded SQLite backend through the Vite proxy". Findings 1 and 6 cannot both be true with that verification — `GET /api/governorates` and `GET /api/properties/{slug}` are wrapped *independently of data*, so any e2e that opened `/properties` or a detail page against this API would have hit finding 1. Either those four pages were never exercised, or they were exercised against a different API build.

---

## Detail

### 1. Critical — response-envelope mismatch crashes 4 of 6 pages

**The API wraps four endpoints; the client types them as bare.** Live-verified response shapes (temporary seeded SQLite in `/tmp/opencode`, `php artisan serve`, `curl -H 'Accept: application/json'`):

| Endpoint | Actual top-level keys | Frontend type (`api.ts`) | Breaks |
|---|---|---|---|
| `GET /api/properties` | `data,links,meta` | `Paginated<Property>` `:60-64,134-136` | ✅ ok |
| `GET /api/properties/featured` | `data` only (no `meta`) | `Paginated<Property>` `:138-140` | latent (see #9) |
| `GET /api/properties/{slug}` | **`data`** (object) | `Property` `:142-144` | **detail page** |
| `GET /api/governorates` | **`data`** (array) | `Governorate[]` `:146-148` | **Listings** |
| `GET /api/directorates` | **`data`** (array) | `Directorate[]` `:150-152` | **Listings** |
| `GET /api/property-types` | **`data`** (array) | `PropertyType[]` `:154-156` | **Entrust, PropertyRequest** |
| `GET /api/site-settings` | bare object | `Record<string,string>` `:66,158-160` | ✅ ok |

Command and output:

```
$ curl -s -H "Accept: application/json" http://127.0.0.1:9913/api/governorates | head -c 120
{"data":[{"id":4,"name_ar":"\u0625\u0631\u0628\u062f","name_en":"Irbid","directorates":[{"id":10,…
$ curl … /api/properties/<slug> | php -r '…implode(",",array_keys($j))…'
data
```

`request()` returns the raw body (`api.ts:116  return body as T;`) — there is no unwrap anywhere (`grep -rn "body.data\|'data'" src/lib/api.ts` → no matches; same in `queries.ts`). TypeScript accepts it because the lie is inside the `as T` cast, which is why `tsc --noEmit` passes:

```
$ ./node_modules/.bin/tsc --noEmit && echo TSC-OK
TSC-OK
```

**Crash paths (traced statically; shapes proven live):**

- `Listings`: `useGovernorates()` data is `{data:[…]}` → `FilterBar.tsx:73  {governorates?.map(…)}` → `governorates.map is not a function` → render throws → (no error boundary, #4) the root unmounts → blank page. Same for `directorates` at `FilterBar.tsx:98` and `propertyTypes` at `FilterBar.tsx:122`.
- `Entrust` / `PropertyRequest`: `propertyTypes` `{data:[…]}` → `Entrust.tsx:118`, `PropertyRequest.tsx:112` → same TypeError.
- `PropertyDetail`: `property` is `{data:{…}}` → optional chains and `formatArea(undefined)` survive until `PropertyDetail.tsx:50  <Gallery images={property.images} />` passes `undefined` → `Gallery.tsx:13  images.length` → TypeError → app unmounts.
- `Home` and `Contact` survive (Home correctly reads `featured.data`, which is exactly what the wrapper provides; Contact makes no read queries).

The API contract review already documented this envelope table — `audits/2026-10-05-api-designer-public-api-contract.md:258-266`, including `GET /api/properties/{slug}` → `{data: {…}}` at `:261`. The frontend did not implement it.

**Fix (concrete):** unwrap at the one boundary — in `api.ts`, type the wrapped calls as `Promise<{ data: T }>` (or a small `requestWrapped<T>()`) and return `body.data` for `property`, `governorates`, `directorates`, `propertyTypes`. Do not sprinkle `.data` at call sites; that is four future places to forget. Additionally give `featured` its own `FeaturedResponse = { data: Property[] }` type so `meta` is not claimed (#9), and add a root error boundary in `main.tsx`/`App.tsx` (#4) so the next mismatch degrades to an error card instead of a blank site.

### 2. High — `apply()` drops every filter equal to 1

`Listings.tsx:38`:

```js
if (value !== undefined && value !== '' && value !== 1) { params.set(key, String(value)); }
```

The `!== 1` was meant for `page=1`, but it applies to every key. Executing the exact loop:

```
$ node -e "…replicate apply() from Listings.tsx:34-44…"
after selecting governorate_id=1 + page 3: directorate_id=4&property_type_id=3&sort=newest&page=3
with min_price=1: sort=newest
page 1 only: sort=newest
```

- Selecting the governorate with **id 1** (exists in seed data: live `/api/governorates` ids include `1`) and pressing بحث writes a URL **without** `governorate_id` → results are unfiltered, while the FilterBar still shows the selection (draft is not resynced, #7). Same for `property_type_id=1` (type ids include `1`), `directorate_id=1`, `min_price=1`, `min_size=1`.
- The output above is also exactly the brief's edge case: `directorate_id=4` survives while `governorate_id=1` is dropped → the URL round-trips to a **stale directorate without its governorate**, and the API filters on directorate alone.

**Fix:** drop only `page === 1` explicitly (and `undefined`/`''`); never compare generic values to `1`. A cheap guard: build the URLSearchParams by key list (`search, governorate_id, …`) so each key's default is stated once.

### 3. Medium — English server messages in an Arabic UI; `Retry-After` unused

Live bodies from the temp backend:

```
$ curl -X POST … -d '{}' http://127.0.0.1:9913/api/contacts
{"message":"The first name field is required. (and 4 more errors)","errors":{"first_name":["The first name field is required."],…}}

$ curl -X POST … (min_price 500 > max_price 100) /api/property-requests
{"message":"The max_price value must be greater than or equal to min_price.","errors":{"max_price":[…]}}

$ (11th lead POST)
HTTP/1.1 429 Too Many Requests
Retry-After: 3599
{"message":"Too many requests. Please try again later."}
```

- `LeadForm.tsx:30` puts `messages[0]` straight under the field; `LeadForm.tsx:33` and `Footer.tsx:24` put `body.message` in the form error (`api.ts:111`). Backend locale is `en` (`backend/config/app.php:81  'locale' => env('APP_LOCALE', 'en')`). An Arabic user who submits an empty form sees five English sentences.
- The cross-field `after()` error key **does** map correctly (`max_price` ↔ `PropertyRequest.tsx:144`) — the mapping machinery works; only the language is wrong.
- `vite.config.ts:5` claims the proxy exists so "the browser reads Retry-After on 429s" — `Retry-After: 3599` is indeed present, but `grep -rn "Retry-After\|retry-after" src/` → **no matches**. Nothing reads it. Note the budget is 10 leads **per hour** across all four POSTs plus the footer newsletter (`backend/app/Providers/AppServiceProvider.php:39-40`), so a testing user can be locked out for an hour with an English message.

**Fix:** client-side, map statuses to Arabic copy before display (429 → "عدد كبير من المحاولات… جرّب لاحقاً" plus optional `Retry-After` countdown; generic 5xx → Arabic sentence) and keep field errors only where you have a key; the root fix (locale) belongs to the backend — see the handoff `audits/2026-10-05-handoff-frontend-engineer-to-backend-engineer.md`.

### 4. Medium — submit errors are silent for AT; no error boundary

- `Field` renders the error as a plain `<p>` (`LeadForm.tsx:69-73`) with `aria-describedby` wired (`:60`) — good for when the user later focuses the input, but on submit nothing announces: no `role="alert"`/`aria-live` on field errors, and `useLeadSubmit` (`LeadForm.tsx:18-38`) moves focus nowhere. Only the banner-level `FormError` has `role="alert"` (`LeadForm.tsx:84`), which never fires for field-only failures. A screen-reader or keyboard user pressing إرسال gets no feedback that anything changed.
- `grep -rn "ErrorBoundary\|componentDidCatch\|getDerivedStateFromError" src/` → **no matches**. Combined with #1, any render error = white screen site-wide; the browser back button is the only escape.

**Fix:** give each field-error `<p>` `role="alert"` (or a single live region summarising "N fields have errors") and focus the first invalid control after a failed submit; add one root `<ErrorBoundary>` with a retry link.

### 5. Medium — no loading signal while switching filters or pages

`queries.ts:18  placeholderData: (previous) => previous` is the right tool for keeping previous results, but the consumer only checks `isLoading` (`Listings.tsx:46,55`). Under react-query v5, `isLoading = isPending && isFetching`, and with placeholder data `isPending` is false — so during a filter or page change the UI shows old results with **zero** indication anything is in flight: no spinner, no dimming, and the `aria-live="polite"` wrapper (`Listings.tsx:54`) announces nothing because nothing in it changed yet. When the new page arrives, the entire region swaps and the polite region may dump the whole grid at the reader.

**Fix:** surface `isFetching`/`isPlaceholderData` (opacity on the grid or a small "جارٍ التحديث…" line), and move `aria-live` onto a one-line results summary ("٣٢ نتيجة — صفحة ٢") instead of the grid container (`Listings.tsx:54-84`).

### 6. Medium-low — page-out-of-range state

Live:

```
$ curl … "/api/properties?page=999"
{"data":[],"links":{…,"prev":"…/api/properties?page=998",…},"meta":{"current_page":999,"from":null,"last_page":1,…}}
```

`Listings` renders `total > 0` → count line + **empty grid** (`Listings.tsx:70-84`). When `last_page=1`, `Pagination.tsx:11` returns `null`, so the user sees "٥ نتيجة" with no cards and no controls — the only recovery is hand-editing the URL. With `last_page>1` page numbers do render, so recovery is possible but the highlighted page matches none.

**Fix:** if `meta.current_page > meta.last_page`, treat it as "page not found" (offer "العودة إلى الصفحة ١") or clamp before rendering.

### 7. Low-medium — FilterBar draft vs URL

`FilterBar.tsx:26  const [draft, setDraft] = useState<PropertyFilters>(filters)` initializes once; `grep -rn useEffect src/` → **no matches**, so nothing ever re-syncs it from the URL. Today this is *mostly* masked: `apply()` uses `replace: true` (`Listings.tsx:43`) so filter changes add no history entries, and any navigation away unmounts the component, remounting with fresh state. It becomes a live bug the moment anyone makes filter changes `push`, preserves the list across routes, or lands on a URL whose params disagree with the last draft (and it is the amplifier for #2: dropdown shows a selection the URL no longer has).

Related, live today: directorate options derive from the **applied** `filters.governorate_id` (`FilterBar.tsx:23`), not `draft.governorate_id`. Between changing the governorate and pressing بحث, the directorate dropdown still lists the *old* governorate's directorates — a selection made in that window submits a governorate/directorate pair that matches nothing (silent empty results, no 422).

**Fix:** key the directorate query off `draft.governorate_id` (it already takes an id and is cached per id — `queries.ts:9`), and either resync draft from params via an effect keyed on `location.search` or accept draft as purely form-local state and document it.

### 8. Low — newsletter duplicates the lead machinery

Stated design: "one shared `useLeadSubmit` hook + Field component drive all four lead forms." In reality `useLeadSubmit` drives three pages; `Footer.tsx:13-26` hand-rolls its own `status`/`error` state machine around `api.submit('/api/newsletter', …)`, and `Footer.tsx:71` is the only control relying on bare `required` (its form has no `noValidate`, so the browser message is English/OS-locale). It also loses the `useLeadSubmit` error mapping shape.

**Fix:** either use `useLeadSubmit('/api/newsletter')` in the Footer or narrow the hook's claim to three forms. Minor, but the next person will assume the design doc is true.

### 9. Low — query keys, `featured` typing, slug shadowing

- `queries.ts:5-7`: `properties: ['properties', filters]`, `featured: ['properties','featured']`, `property: (slug) => ['properties', slug]`. Object-vs-string hashing keeps `filters` and `slug` keys apart, but a property whose slug is literally `"featured"` shares a key with the featured list. Backend route order makes that slug special anyway: `routes/api.php:26-27` registers `properties/featured` **before** `properties/{property}`, and slugs come from `Str::slug($title)` with an empty fallback (`Property.php:40`) — an English-titled "Featured" listing makes `/api/properties/featured` both its detail URL and its list URL. Not observed; inferred from code.
- `api.ts:138-140` types `featured` as `Paginated<Property>` but the response has no `links`/`meta` (`PropertyController.php:79  ->limit(6)`, contract doc `:260`). `Home.tsx:59,64` only touches `.data` today, so it works; the contract review explicitly warned this is "the one that will actually hurt" (contract `:268`).

**Fix:** namespace detail keys as `['properties','detail',slug]`, give featured a `{data: Property[]}` type, and (backend) reserve the `featured` slug — handoff filed.

### 10. Low — `.num` bidi and input direction (reasoned, not rendered)

`index.css:44-51` forces `direction: ltr; unicode-bidi: isolate` on `.num`. It is applied to **strings that mix digits with Arabic units**: `formatPrice` returns `` `${n} د.أ` `` (`format.ts:11-13`) and is wrapped whole (`PropertyCard.tsx:64-65`, `PropertyDetail.tsx:80`); `formatArea` likewise (`format.ts:15-17`, `PropertyCard.tsx:46`).

Reasoning from UAX#9 (not rendered in a browser — treat the visual claim as reasoned): inside an LTR isolate, logical order `[amount][space][د.أ]` displays amount-left, unit-right; an RTL reader scanning right-to-left hits the unit first — the opposite of the natural Arabic reading order you get without the override. Confirmed context: digits are Arabic-Indic under `ar-JO` (`node -e "new Intl.NumberFormat('ar-JO').format(12345)"` → `١٢٬٣٤٥`), so the scramble `.num` defends against does not occur for these strings.

Also: `input[type=number|email|tel]` are LTR (`index.css:46-48`) while `type=search` (the بحث field, `FilterBar.tsx:46-53`) stays RTL — in the same form grid, price placeholders/values sit left, search text sits right.

**Fix:** wrap only the numeric segment in `.num` and leave the Arabic unit outside the isolate (or drop `.num` from Arabic-unit strings entirely); align all FilterBar inputs to one direction.

### 11. Low — gallery a11y details

- `Gallery.tsx:55-62`: `role="tablist"`/`role="tab"`/`aria-selected` with **no** `tabpanel`, no `aria-controls`, no arrow-key navigation — screen readers announce "tab" into nothing. Plain buttons with `aria-current` would be more honest than a half-implemented tabs pattern.
- Every slide gets the same `alt={property.title}` (`PropertyDetail.tsx:50`) — arrowing announces identical labels; index-aware alt (or `alt=""` after the first, since the figure caption/title already names the property) would be more useful.
- `Gallery.tsx:21` clamps a stale `index` for display, but `aria-selected={i === index}` (`:61`) and `step()` (`:24`) use the raw value — if `images` shrinks while the component stays mounted, the main image and the highlighted thumbnail disagree until the next click. Low: no in-app path currently re-navigates between two detail pages without unmounting.

### 12. Low — performance and small traps

- **Bundle (measured):** `dist/assets/index-CJn00ECT.js` = 339,315 B raw / **101,785 B gzip**; CSS 25,224 B / 5,342 B gzip. Matches the stated 339 KB / ~103 KB. Reasonable for react-dom + router + query; lucide-react imports are per-icon and tree-shake. No action required today.
- **Sourcemap shipped:** `vite.config.ts:22  sourcemap: true` → `dist/assets/index-CJn00ECT.js.map` = **1,809,564 B**. Deliberate or not — decide whether production deploys publish source; it is the largest artifact by 5×.
- **No route splitting:** all six pages eagerly imported (`App.tsx:41-47`). Fine at this size; `React.lazy` per route is the one-liner to reach for if the chunk grows.
- **`retry: 1` retries 4xx** (`App.tsx:15`): a 404 detail page (`PropertyDetail.tsx:15`) or a 422 from a bad id in the URL (`PropertyController.php:45-57` validates `exists:`) refetches once for nothing. Prefer `retry: (n, err) => !(err instanceof ApiError && err.status < 500) && n < 1`.
- **Pagination renders every page number** (`Pagination.tsx:15`) — at 12/page, a 1,000-row catalog yields 84 buttons; window or ellipsis at a threshold.
- **Images:** card images are `loading="lazy"` (`PropertyCard.tsx:19`) with `aspect-[4/3]` containers reserving space (no CLS) ✅; gallery main image is eager (correct — it is the LCP) and its container reserves `aspect-[16/9]` ✅; thumbnails have fixed `h-16 w-24` ✅. Nothing to fix.
- `intParam` uses `parseInt` (`Listings.tsx:8-16`): `?min_price=1.5` truncates to `1` and `?gov=1abc` → `1`. Only reachable by hand-edited URLs (number inputs + native step/min block decimals in the UI), but it is a silent round-trip loss.

---

## Checked — no problem found

These were in scope as explicit questions; they hold up. Listed so the next reviewer does not re-derive them.

- **Cache invalidation after lead submissions — none needed (verified).** No query key reads lead data; `submit()` bypasses react-query entirely (`LeadForm.tsx:25`, `Footer.tsx:19`) and leads are write-only rows. There is nothing to invalidate. (If a future "thank you" page ever reads `['leads']`, switch to `useMutation` then.)
- **React Query keys mirror the API, apart from #1/#9 (verified).** One key per endpoint, filters object keyed stably (`Listings.tsx:21-32` always includes `sort`/`page`, so keys do not thrash); reference data (`governorates`, `property-types`, `site-settings`) gets `staleTime: 10 min` (`queries.ts:41,58,66`) — right for admin-editable data; listings `staleTime: 0` + `refetchOnWindowFocus: false` (`App.tsx:16`) is a sane listings policy.
- **`Field`/`cloneElement` is safe as used (verified).** All children are bare `<input>/<select>/<textarea>` (e.g. `Contact.tsx:41-49`, `Entrust.tsx:100-109`), none carries its own `id`/`aria-*`, and `cloneElement` merges props so the child's `value`/`onChange` survive — only `id`, `aria-invalid`, `aria-describedby` are set (`LeadForm.tsx:57-61`). No refs are involved (React 19: refs are ordinary props; none passed). Caveats to remember: a future composite child that doesn't forward props would silently drop them, and a child-supplied `aria-describedby` would be clobbered — a one-line comment on `Field` would prevent both.
- **Payload construction matches the backend rules (verified against `Store*Request.php` + live 422s).** `Number()` coercion for all numeric fields (`Entrust.tsx:32-35`, `PropertyRequest.tsx:34-40`), empty → `undefined` → dropped by `JSON.stringify` → backend `nullable` accepts missing; `service_type` always sent with default (`Entrust.tsx:20`); `Contact` has no numerics. Coercion of `undefined` keys is correct.
- **RTL arrow logic is correct (verified against `index.html:2  dir="rtl"` and `index.css:26-28`).** Pagination: previous = `ChevronRight` on the right (`Pagination.tsx:19-27`), next = `ChevronLeft` (`:45-53`), labels match, disabled states match, `aria-current="page"` present (`:38`). Gallery: prev-right/`step(-1)`, next-left/`step(1)` (`Gallery.tsx:34-49`) — consistent. No bug here.
- **Empty states exist and are reachable (verified):** listings (`Listings.tsx:63-68`), homepage featured (`Home.tsx:59-61`), gallery with no images (`Gallery.tsx:13-19`), detail 404 (`PropertyDetail.tsx:15-25`), success banners (`LeadForm.tsx:90-99`), newsletter status (`Footer.tsx:81-82`). The gap is #6 (page-out-of-range) and the crash in #1.
- **`site-settings` bare/empty shape is safe here (verified):** footer only does property access (`Footer.tsx:32-33,51-59`), never iteration, so the documented `[]`-when-empty case (contract `:337` region) degrades to the fallback strings rather than crashing.
- **State has one home (verified):** listing filters derive from `searchParams` each render (`Listings.tsx:21-32`); no server data is mirrored into local stores; the only parallel state is FilterBar's deliberate input draft (#7) and per-form input values, which are legitimately local.

## Recommended fix order

1. **#1 unwrap** in `api.ts` (+ confirm each of the four pages renders against the live API) — everything else is unreadable until this is in.
2. **#2 `apply()` condition** — small, silently wrong results.
3. **#4 error boundary + field-error announcement** — makes the next failure survivable and fixes the submit UX.
4. **#3 localized status messages** (client map now; backend locale via handoff).
5. **#5 fetching indicator, #6 page clamp, #7 draft sync**, then the low items as touched.

## What I verified, and what I did not

**Verified:** read all in-scope files; `tsc --noEmit` → `TSC-OK`; measured `dist` sizes with `ls`/`gzip`; ran `apply()`'s exact loop in node; booted the backend against a **temporary** seeded SQLite in `/tmp/opencode` (the repo's `backend/database/database.sqlite` has only framework tables — `no such table: properties`, confirmed via `sqlite_master` query) and `curl`ed every read endpoint, a 422, an inverted-range 422, and an exhausted 429; greps for `useEffect`, `ErrorBoundary`, `Retry-After`, unwrap logic; `Intl` digit check for `ar-JO`.

**Not verified:** I did not run a browser — the crashes in #1 are a static trace against live-proven response shapes, not a captured stack trace; the bidi reading-order claim in #10 is UAX#9 reasoning, not a rendered screenshot; the prior "end-to-end" verification claimed in the brief could not be reproduced (repo DB unseeded) and is contradicted by findings 1 and 6; no MySQL-specific behaviour was tested (the API contract review `:370` already flags its own SQLite-only gaps).

**Not fixed:** read-only task — no source files were edited. Backend-owned items (route shadowing, message locale) are handed off in `audits/2026-10-05-handoff-frontend-engineer-to-backend-engineer.md`.
