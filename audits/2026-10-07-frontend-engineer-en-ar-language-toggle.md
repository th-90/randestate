# EN/AR language toggle — frontend implementation report

**Agent:** frontend-engineer · **Date:** 2026-10-07 · **Scope:** `randestate/frontend` (full English/Arabic toggle)
**State:** done — `tsc` clean, build green, 51/51 runtime checks against the built bundle.

## Summary

| # | Item | Status | Evidence |
|---|------|--------|----------|
| 1 | New file `src/lib/i18n.tsx` — 129-key dictionary, module store, `useSyncExternalStore` | done | `src/lib/i18n.tsx:14` (`ar`), `:190` (`StringKey`), `:192` (`en` typed `Record<StringKey,string>`), `:392` (`setLang`), `:421` (`t`), `:438` (`localName`), `:447` (`useI18n`) |
| 2 | Every Arabic string moved into the dictionary (168 grep hits → 0 outside `i18n.tsx`) | done | verification grep below returns nothing |
| 3 | Header toggle always visible, target-language text, current-language `aria-label`, `lang="ar"` wrapper | done | `src/components/Header.tsx:41-57` |
| 4 | `Accept-Language: ar\|en` on every `fetch` | done | `src/lib/api.ts:98-106`; runtime-verified for `ar` **and** `en` (below) |
| 5 | `dir`/`lang` update on toggle **and** on first load with stored `en` | done | `src/lib/i18n.tsx:386`; runtime reload check below |
| 6 | `localStorage.randestate.lang`, default `ar` unchanged | done | `src/lib/i18n.tsx:373-384` |
| 7 | Locale-aware `format.ts` (formatters cached per locale, units `د.أ/م²` ↔ `JOD/m²`, outside `.num` isolate) | done | `src/lib/format.ts:5-38`, comment `:27-30` |
| 8 | `usePageTitle` localized + refreshes on toggle | done | `src/lib/usePageTitle.ts:11-15` |
| 9 | `index.css` `direction: rtl` removed; `.num` LTR-isolate block untouched | done | only `direction` left in `src/index.css:51` (`ltr`, inside `.num`) |
| 10 | Chevron direction follows `dir` in Pagination/Gallery; RTL byte-identical | done | `src/components/Pagination.tsx:21-22`, `src/components/Gallery.tsx:28-29`; runtime: RTL prev computed `right:12px` + chevron-right, LTR prev `left:12px` + chevron-left |
| 11 | Positional → logical utilities, RTL identical | done | `src/App.tsx:86` (`focus:start-2`), `src/components/Gallery.tsx:45,53`, `src/components/PropertyCard.tsx:31` |
| 12 | `x.name_ar` renders replaced by `localName()` | done | grep `name_ar` in `src/components`/`src/pages` → none (types remain at `src/lib/api.ts:11,17,24`) |

**Key namespace:** 21 flat namespaces — `site, lang, nav, page, common, a11y, label, filter, sort, home, listings, detail, contact, entrust, request, form, lead, footer, card, unit, error`. **129 keys** (258 dict lines ÷ 2), interpolation vars: `{page}`, `{i}`, `{n}`.

**Files changed (19):** 1 created (`src/lib/i18n.tsx`), 18 edited — `App.tsx`, `components/{Header,Footer,FilterBar,Gallery,LeadForm,Pagination,PropertyCard}.tsx`, `pages/{Home,Listings,PropertyDetail,Contact,Entrust,PropertyRequest}.tsx`, `lib/{api,format,usePageTitle}.ts`, `index.css`. `index.html` and `main.tsx` untouched.

## Verification

```
$ npx tsc --noEmit
(no output, exit 0)

$ npm run build
✓ 1967 modules transformed.
dist/assets/index-Cfn5Hb2E.css   27.23 kB │ gzip: 5.67 kB
dist/assets/index-FjLoV1oW.js   353.67 kB │ gzip: 106.94 kB
✓ built in 579ms
(exit 0; the [SOURCEMAP_BROKEN] line is the pre-existing @tailwindcss/vite plugin warning, present before this change)

$ grep -rnP "[\x{0600}-\x{06FF}]" src --include='*.tsx' --include='*.ts' | grep -v 'src/lib/i18n.tsx'
(no output — exit 1)
```

The final grep returns **zero** lines — not merely "only legitimate ones". `name_ar` and `lang="ar"` are pure ASCII, so they never appear in a script-range grep; they were checked separately:

```
$ grep -rn "name_ar" src --include='*.ts' --include='*.tsx'
src/lib/i18n.tsx:436,438,443   (localName helper)
src/lib/api.ts:11,17,24        (interface fields)

$ grep -rn 'lang="ar"' src --include='*.tsx' | grep -v i18n.tsx
src/components/Header.tsx:55   <span lang="ar">{t('lang.nameArabic')}</span>
```

### Runtime — built bundle driven over CDP (chrome-headless-shell, fixture API)

No test framework is allowed, so the smoke test lives outside the project at `/tmp/opencode/cdp-smoke.mjs` (zero dependencies: Node's global WebSocket + CDP `Fetch.fulfillRequest` fixtures, since the backend on `:8000` is currently 500-ing — see Findings). It ran against `vite preview` of the production build: **51/51 checks passed.**

Exercised states: initial `ar` load · toggle → `en` · reload persistence · re-toggle → `ar` · listings (7 sort labels, select options both langs) · property detail (both langs) · API error state · empty state · out-of-range state · 404 · mobile 375 px viewport. Sample of the output:

```
PASS  ar: <html dir=rtl lang=ar>
PASS  ar: Accept-Language header = ar
PASS  ar: pagination prev = chevron-right (unchanged RTL)
PASS  en: <html dir=ltr lang=en>
PASS  en: persisted key                                   (localStorage randestate.lang = en)
PASS  en: toggle text عربي lang=ar aria in English         (aria-label "Switch language to Arabic")
PASS  en: document title refreshed                        (Land — Land in Jordan)
PASS  reload: Accept-Language now en                      (header sent on first load with stored en)
PASS  en: DB title stays Arabic                           (property.title not invented-translated)
PASS  en detail: date formatted en-US                     (September 15, 2026)
PASS  ar detail: gallery prev on right=12px (byte-identical to original right-3)
PASS  en state: listings error / empty results / out-of-range + interpolation
PASS  mobile: toggle visible next to hamburger, outside collapsible menu
PASS  mobile: no horizontal scroll at 375px
51/51 checks passed
```

Not exercised: screen-reader output (no AT available), and backend-originated messages (backend localization is the parallel engineer's work — only the transport header was verified here).

## Detail — decisions worth reviewing

1. **`request()` header merge order fixed** (`src/lib/api.ts:97-106`). The original spread `...init` *after* `headers`, so any call passing its own headers (every POST in `api.submit`) replaced the merged block and dropped `Accept`. `Accept-Language` cannot be optional per the contract, so the merge now happens after `...init`. Net effect: POSTs regain `Accept: application/json` too. This is the one behavioural change beyond the literal instruction "add the header inside `request()`".
2. **`CURRENCY`/`AREA_UNIT` are now functions** (`src/lib/format.ts:31-37`), reading `t('unit.jod')`/`t('unit.m2')`. Module-level consts cannot be locale-aware; call sites changed from `{CURRENCY}` to `{CURRENCY()}` in `PropertyCard.tsx:50,70` and `PropertyDetail.tsx:37,92` — still rendered as siblings of the `.num` span, never inside it (bidi comment preserved at `format.ts:27-30`).
3. **Class-boundary extractions:** the error boundary is a class, so its copy moved into `ErrorFallback()` (`src/App.tsx:27-44`) and the skip link into `SkipLink()` (`src/App.tsx:79-91`) — both call `useI18n()`, keeping `App` itself unsubscribed so a toggle doesn't re-render the whole tree from the root. 19 `useI18n()` call sites across 16 files; `Field`/`FormError`/`SuccessBanner` intentionally don't subscribe (they render props from subscribing parents).
4. **English copy** uses the site's register: Governororate, Directorate, Plot number, JOD, "Land for sale or rent", "List land". `localName` (`i18n.tsx:438-444`) prefers `name_en` only when non-empty; Arabic remains the fallback because `name_ar` is the populated column.

## Findings (worst first)

| Severity | Finding | Location |
|----------|---------|----------|
| Medium (pre-existing, env) | Backend on `127.0.0.1:8000` answers every `/api/*` with 500: `SQLSTATE[HY000] [1045] Access denied for user 'randestate'@'localhost'` — the running instance points at MySQL, while `backend/database/database.sqlite` exists. Not fixed: outside `frontend/`. Frontend verification therefore used intercepted fixtures. | `backend/storage/logs/laravel.log` (entries 2026-10-07 08:53:29) |
| Low (pre-existing, fixed here) | `request()` spread order silently dropped the `Accept` header on all POSTs; fixed as a prerequisite for the `Accept-Language` contract. | was `src/lib/api.ts:95-98`, now `:97-106` |
| Info | Backend already ships `SetApiLocaleFromAcceptLanguage` middleware, so the header now has a consumer. | `backend/app/Http/Middleware/SetApiLocaleFromAcceptLanguage.php` (read only) |

## Deliberately left untranslated / unchanged

- **DB content:** `Property.title`, `description`, `village`, `plot_number` and site settings (`company_name`, address, tagline) render exactly as the server returns them in English mode — no invented translations (per spec).
- **Backend messages** (`ApiError.message`, 422 field errors): rendered as received; they arrive localized because the frontend now sends the header. If the user toggles language while an error is displayed, that string stays in the language it arrived in (state stored at arrival) until the next submit/refetch — same behaviour as the pre-existing `fieldErrors`.
- **`index.html`**: keeps `lang="ar" dir="rtl"` (spec) and its Arabic `<title>`/meta description — the SPA overwrites `document.title` on mount (`usePageTitle`); the static shell only shows for the pre-hydration instant.
- **Arrow icons on non-pagination controls:** `Home.tsx:49` "View all" and `PropertyDetail.tsx:23` back-links keep `ArrowLeft` in both languages. The handoff scoped dir-dependent chevrons to Pagination and Gallery; flipping these would be an unrequested restyle of RTL-unchanged markup.
- **No query-key change for React Query** — the API returns `name_ar`+`name_en` in one payload, so cached data is language-complete; hooks untouched per spec.
