# Handoff — frontend-engineer → backend-engineer

**Task:** Frontend English/Arabic toggle (assistant's implementation task); backend half is localizing API-originated messages from `Accept-Language`.
**State:** done (frontend side) — the header contract is live and verified; backend integration is yours.

## Changed

| File | Change |
|---|---|
| `randestate/frontend/src/lib/i18n.tsx:14-366` | New: 129-key ar/en dictionary + module store (`getLang`/`setLang`/`subscribe`/`t`/`localName`/`useI18n`). Default `ar`, persisted at `localStorage['randestate.lang']`. |
| `randestate/frontend/src/lib/api.ts:97-106` | `request()` sends `Accept-Language: <ar\|en>` on every fetch; headers now merge *after* `...init` so per-call headers can't clobber it (this also restores `Accept` on POSTs, which the old spread had been dropping). |
| `randestate/frontend/src/lib/format.ts` | Locale-aware `Intl` (ar-JO / en-US, cached per locale); `CURRENCY()`/`AREA_UNIT()` now functions → `JOD`/`m²` vs `د.أ`/`م²`. |
| `randestate/frontend/src/lib/usePageTitle.ts:11-15` | Title composes localized site name; effect depends on `[full, lang]`. |
| `randestate/frontend/src/index.css:26-30` | Removed `html { direction: rtl }` — `<html dir>` governs now. `.num` LTR-isolate block untouched. |
| `randestate/frontend/src/components/Header.tsx:41-57` | Language toggle button, always visible (next to hamburger on mobile). |
| `randestate/frontend/src/App.tsx`, `components/{Footer,FilterBar,Gallery,LeadForm,Pagination,PropertyCard}.tsx`, `pages/{Home,Listings,PropertyDetail,Contact,Entrust,PropertyRequest}.tsx` | All 168 Arabic strings resolved via `t()`; `name_ar` renders → `localName()`; Pagination/Gallery chevrons follow `dir`. |

## Verified

```
$ npx tsc --noEmit
(no output, exit 0)

$ npm run build
✓ 1967 modules transformed. … ✓ built in 579ms   (exit 0)

$ grep -rnP "[\x{0600}-\x{06FF}]" src --include='*.tsx' --include='*.ts' | grep -v 'src/lib/i18n.tsx'
(no output — every Arabic-script string now lives in i18n.tsx)
```

Runtime, against the **production build** via `vite preview` + chrome-headless-shell CDP with a fixture API (the real backend is 500-ing — see below). 51/51 checks passed, including the transport contract:

```
PASS  ar: Accept-Language header = ar            (on first load, default language)
PASS  reload: Accept-Language now en             (after toggle + reload, first load with stored en)
PASS  reload: no request missing the header      (every /api request in both languages carries it)
PASS  en: persisted key                          (localStorage randestate.lang = 'en')
PASS  en: <html dir=ltr lang=en>
```

Header value is exactly `ar` or `en` — never `ar-JO`/`en-US`. Test script: `/tmp/opencode/cdp-smoke.mjs` (outside the project; no test framework allowed in it).

## Not done / do not redo

**Deliberately not done:**
- Property `title`/`description`/`village` and site-settings strings stay as stored (Arabic) in English mode — no invented translations. Your localization covers **messages you generate**: validation errors, success toasts, 429/404/500 bodies.
- Frontend renders `ApiError.message` and 422 field errors exactly as received. If a user toggles language while an error is on screen, that text stays in the language it arrived in until the next submit — accepted, mirrors the existing `fieldErrors` behaviour. No re-fetch on toggle is planned.
- English arrow icons on Home "View all" / detail back-links kept as-is (the handoff scoped dir-dependent chevrons to Pagination + Gallery).

**Do not redo:**
- The frontend header contract is implemented and runtime-verified — don't add a fallback path that ignores `Accept-Language`.
- Query keys were deliberately **not** made language-dependent: `/api/governorates` etc. return `name_ar` + `name_en` in one payload, so the cache is language-complete. Don't split the payload per locale.
- `frontend/index.html` keeping `lang="ar" dir="rtl"` is the agreed default, not an oversight.

**Open questions for backend-engineer:**
- The API instance on `127.0.0.1:8000` answers every `/api/*` with 500: `SQLSTATE[HY000] [1045] Access denied for user 'randestate'@'localhost' (Connection: mysql …)` (`backend/storage/logs/laravel.log`, 2026-10-07 08:53:29), while `backend/database/database.sqlite` exists. Which DB is the integration environment supposed to use? Until that's answered, end-to-end checks against the real backend can't run — my smoke test used intercepted fixtures.
- Your `SetApiLocaleFromAcceptLanguage` middleware is already in the pipeline (`app/Http/Middleware/SetApiLocaleFromAcceptLanguage.php`) — confirm it accepts bare `ar`/`en` (no region), since that is what the frontend sends.

## Evidence

- File/line refs above are from the state on 2026-10-07 after the build; `audits/2026-10-07-frontend-engineer-en-ar-language-toggle.md` carries the full check list (51 runtime assertions, dictionary inventory, deliberate-left list).
- Backend 500 claim: exact log line quoted in that report's Findings table (`backend/storage/logs/laravel.log`, 2026-10-07 08:53:29) — reproduced with `curl http://127.0.0.1:8000/api/site-settings` → `500 {"message":"خطأ في الخادم."}`.
