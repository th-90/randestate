# Handoff — assistant → project owner / next engineer

**Task:** Add an English/Arabic language toggle to the randestate website (`/home/admin/AGY/randestate`), full stack — asked by the project owner after reading the previous handoff (`2026-10-07-handoff-assistant-to-next.md`).
**State:** `done` — implemented by `frontend-engineer` + `backend-engineer` in parallel against a fixed contract, then implemented changes verified and extended by `assistant`. All checks below were re-run by `assistant` after the last edit, not copied from the specialists' reports.

## Changed

### Frontend (`frontend/`, one new file + 18 edits)

| File | Change |
|---|---|
| `frontend/src/lib/i18n.tsx` | **New.** 129 keys × `ar`/`en`, `type StringKey = keyof typeof ar`, `en: Record<StringKey, string>` so `tsc` fails on a missing translation. Module-level store + `useSyncExternalStore` (no Context, no provider): `getLang()`, `setLang()`, `t(key, vars?)` with `{name}` interpolation, `localName()` for `name_ar`/`name_en`, `useI18n()`. `applyDocumentLang()` runs at module load (`i18n.tsx:386`) so a stored `en` is applied before React mounts. Default `ar`, persisted in `localStorage` key `randestate.lang`. |
| `frontend/src/lib/api.ts:103` | `Accept-Language: getLang()` on every request — the header the backend contract keys on. |
| `frontend/src/lib/format.ts` | Locale-aware (`ar-JO` vs `en-US`), formatters cached per locale. `CURRENCY`/`AREA_UNIT` became functions (`د.أ`/`م²` ↔ `JOD`/`m²`), still rendered **outside** the `.num` LTR isolate. |
| `frontend/src/lib/usePageTitle.ts` | Localized site name; effect depends on both the composed title and `lang` so the title refreshes on toggle. |
| `frontend/src/components/Header.tsx:44-57` | Toggle button outside the collapsible menu (visible on mobile too). Visible text = target-language endonym (`English` / `عربي` with `lang="ar"`), `aria-label` in the current language. |
| `frontend/src/components/Pagination.tsx:21-23`, `Gallery.tsx:28-30` | Chevron side follows `dir`: RTL keeps `ChevronRight`=prev exactly as before, LTR mirrors. |
| `frontend/src/index.css` | Removed `direction: rtl` from `html` (the `dir` attribute now governs); `.num`/inputs keep `direction: ltr; unicode-bidi: isolate`. |
| `frontend/src/App.tsx`, `components/{Footer,FilterBar,LeadForm,PropertyCard}.tsx`, `pages/{Home,Listings,PropertyDetail,Contact,Entrust,PropertyRequest}.tsx` | Every Arabic literal (headings, buttons, labels, options, placeholders, `aria-label`s, sr-only text, empty/error states) moved into the dictionary; every `x.name_ar` render → `localName(x)`; module-level label arrays (nav, sort options) now hold keys resolved at render time. |
| `frontend/src/App.tsx:86` | Skip link `focus:right-2` → `focus:start-2` (identical RTL rendering, correct LTR corner). |

### Backend (`backend/`, one middleware + message extraction)

| File | Change |
|---|---|
| `backend/app/Http/Middleware/SetApiLocaleFromAcceptLanguage.php` | **New.** Resolves `ar`/`en` from `Accept-Language` (region subtags collapse to the primary tag, client-preference order), falls back to `config('app.locale')` for a missing/unsupported header. Inert outside `api/*` so the Filament panel keeps its own locale. |
| `backend/bootstrap/app.php:27` | `$middleware->prepend(...)` — **global**, not the api group: group middleware never runs for an unmatched route, and routing itself throws the 404 for e.g. `GET /api/does-not-exist`. Lines 61, 66, 82: the 404/429/500 literals → `__()`. |
| `backend/app/Http/Controllers/Api/LeadController.php:22,33,40,47` | 4 success messages → `__()`. |
| `backend/app/Http/Requests/StorePropertyRequestRequest.php:62` | Inverted price/size range message → `__()`. |
| `backend/lang/ar/api.php`, `backend/lang/en/api.php` | **New.** 8 keys (`api.not_found`, `api.rate_limited`, `api.server_error`, `api.contact_received`, `api.newsletter_subscribed`, `api.entrustment_received`, `api.property_request_received`, `api.range_inverted`). Arabic values byte-identical to the old literals (the suite asserts them). |
| `backend/lang/en/validation.php` | **New.** Framework's complete English rule set + a 20-entry English `attributes` map. |
| `backend/lang/ar.json` | **New.** `(and :count more error)` / `(and :count more errors)` in Arabic — see *Do not redo*. |
| `backend/tests/Feature/ApiLocaleTest.php` | **New.** 11 tests: English 404/validation/success/429/500, `en-US` collapse, `ar-JO` keeps Arabic, `fr` and missing header fall back, unmatched-route 404, Arabic summary suffix. |
| `backend/tests/TestCase.php:19` | `$serverVariables = ['HTTP_ACCEPT_LANGUAGE' => '']` — Symfony's `Request::create()` fabricates `Accept-Language: en-us,en;q=0.5` for every test request, which was silently turning the "no header" tests into English clients. No existing test file or assertion was modified. |

Specialist reports: `audits/2026-10-07-frontend-engineer-en-ar-language-toggle.md`, `audits/2026-10-07-backend-engineer-api-locale.md`, `audits/2026-10-07-handoff-frontend-engineer-to-backend-engineer.md`.

## Verified

```
$ cd frontend && npx tsc --noEmit
TSC-OK

$ npm run build
dist/assets/index-Cfn5Hb2E.css   27.23 kB │ gzip:   5.67 kB
dist/assets/index-FjLoV1oW.js   353.67 kB │ gzip: 106.94 kB
✓ built in 522ms

$ grep -rnP "[\x{0600}-\x{06FF}]" src --include='*.tsx' --include='*.ts' | grep -v 'src/lib/i18n.tsx' | grep -v "name_ar"
CLEAN            # zero Arabic literals left outside the dictionary

$ cd ../backend && php artisan test --compact
{"tool":"phpunit","result":"passed","tests":86,"passed":86,"assertions":261,"duration_ms":2386}

$ vendor/bin/pint --dirty --format agent
{"tool":"pint","result":"passed"}

$ grep -rnP "[\x{0600}-\x{06FF}]" app bootstrap routes | grep -v 'lang/'
CLEAN            # zero hardcoded Arabic outside lang/
```

Live HTTP (throwaway SQLite `/tmp/rs-e2e.sqlite` + `php artisan serve`, real requests — not the test harness):

```
-- no Accept-Language, POST /api/contacts {"email":"bad"}:
{"message":"حقل الاسم الأول مطلوب. (و4 أخطاء أخرى)", "errors":{... Arabic ...}}

-- Accept-Language: en-US,en;q=0.9, same request:
{"message":"The first name field is required. (and 4 more errors)", "errors":{... English ...}}

-- GET /api/nope  (unmatched route, Accept-Language: en): {"message":"Not found."} [404]
-- GET /api/nope  (no header):                           {"message":"غير موجود."} [404]
-- POST /api/newsletter, Accept-Language: en:            {"message":"Subscribed successfully."}
```

The frontend emits the header (`api.ts:103`) and the backend honours it (above) — each half verified separately against a live process; the two were never exercised in one browser session (see *Not done*).

## Not done / do not redo

**Deliberately not done:**
- **Property/site content stays single-language.** `title`, `description`, `village`, `neighborhood`, and `site_settings.company_name` are single columns with Arabic values; English mode shows them as-is. Translating them needs per-language content columns — a schema + editorial decision, not a UI task.
- **`index.html` static `<title>` and meta description** remain Arabic. The SPA overwrites `document.title` on mount; meta description is only seen by crawlers, which get the Arabic default.
- **Filament admin panel** remains Arabic (out of scope, and the middleware is inert outside `api/*`).
- **API messages already on screen are frozen at arrival** — toggling the language does not re-submit a failed form to re-translate its error text.
- **Home/detail `ArrowLeft` back-links** are not dir-dependent; the previous handoff scoped mirrored chevrons to Pagination + Gallery only.
- **Still outstanding from the previous handoff:** MySQL deploy steps (`migrate --seed`, `storage:link`, admin smoke test) blocked on DB access; first git commit needs explicit approval; browser/NVDA accessibility pass never run (no browser session was driven for this feature either — the toggle has had no real screen-reader check); `TRUSTED_PROXIES` and CORS publishing.
- **`/tmp/rs-e2e.sqlite` left behind** — file deletion is denied by this session's permission rules. Delete it when convenient.

**Do not redo:**
- **The "(and N more errors)" suffix does not live in `validation.php`.** `ValidationException::summarize()` calls `choice()` with a *bare* key, so it resolves as a JSON translation → `lang/ar.json`. Adding it to `lang/ar/validation.php` does nothing (I tried it; `Lang::get` on the group key succeeds while the actual `choice()` call still returns English). English needs no file — the raw key itself reads as English.
- **`lang/en/validation.php` must stay even though the framework falls back for English.** Framework fallback covers `errors.*`, but our FormRequest calls `__('validation.attributes.max_price')` directly and the framework's `attributes` map is empty, which leaks `validation.attributes.max_price` into a message.
- **`tests/TestCase.php` seeding an empty `Accept-Language` must stay.** Without it Symfony fabricates an English header for every test and the Arabic-default tests fail for a reason that has nothing to do with the middleware. Do not "fix" this by special-casing the header string in the middleware — it is byte-identical to a genuine client.
- **Do not scope the locale middleware to the api route group** — group middleware does not run for unmatched routes, and that is exactly where a 404 gets rendered.
- **Component rule:** `t()` reads module state, so a component only re-renders on toggle if it calls `useI18n()`. Any new component rendering language-dependent text must call it (every current one does — verified by grep: every file importing `i18n` except `api.ts`/`format.ts` calls `useI18n()`, and those two read `getLang()` per call).
- The previous handoff's "Do not redo" list still stands: the `{data:[...]}` envelope, RTL chevron directions under RTL, `is_admin` not fillable, `[column, direction]` sort pairs, tests asserting error keys not message text, the reserved `featured` slug.

**Open questions for the project owner:**
- **Bilingual property content**: do `title`/`description` ever get English columns? Until then English mode is UI-translated with Arabic content — say so if that matters for launch.
- **Default language for a first-time visitor** is `ar` (unpersisted choice until they toggle). If you want `navigator.language` sniffing on first visit, that is a small addition to `readStoredLang()`.
- **The dev server on `:8000` still 500s** (`Access denied for user 'randestate'@'localhost'`): `.env` points at MySQL, which is unavailable here — the same blocker as the previous handoff, hit again by the frontend specialist during runtime checks.
- **Git**: still untracked; the first commit needs your go-ahead.

## Evidence

- Verification blocks above were re-run by `assistant` in this session after the final edit (`lang/ar.json` + the new test), not copied from the specialists.
- Locale contract details and per-file citations: `audits/2026-10-07-frontend-engineer-en-ar-language-toggle.md`, `audits/2026-10-07-backend-engineer-api-locale.md`.
- The Arabic summary-suffix fix and its test are `assistant`'s own work: `backend/lang/ar.json`, `backend/tests/Feature/ApiLocaleTest.php` (`test_the_arabic_validation_summary_suffix_is_arabic`).
- Not verified: any rendered/AT check of the toggle, and a single-session browser run where the SPA flips language and a live backend answers in the other language. Both halves were verified independently (CDP smoke against fixtures for the frontend per its report; live curl for the backend as quoted above).
