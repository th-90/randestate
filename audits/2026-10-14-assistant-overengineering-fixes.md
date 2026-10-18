# Over-engineering fixes — Phase 1 & 2

**Date:** 2026-10-14
**Author:** assistant
**Scope:** `randestate/frontend` — the fixes from `audits/2026-10-14-senior-dev-frontend-overengineering.md` and `audits/2026-10-14-perf-engineer-frontend-cost.md`, executed per `audits/2026-10-14-fix-plan.md`.
**Status:** Phase 1 complete and verified. Phase 2 complete and build-verified. Phase 3 not started (blocked on two open decisions).

---

## 1. What changed

### Phase 1 — dead code, duplication, small wins

| # | Change | Files |
|---|--------|-------|
| 1.1 | Disabled Vite's `modulePreload` polyfill (baseline browsers support it) | `vite.config.js` |
| 1.2 | Un-exported 5 symbols with no external callers | `lib/i18n.jsx` (`STORAGE_KEY`, `subscribe`), `lib/theme.js` (`THEME_STORAGE_KEY`, `getTheme`, `subscribeTheme`) |
| 1.3 | `localName` now delegates to `localized` instead of duplicating the fallback | `lib/i18n.jsx` |
| 1.4 | Extracted the RTL/LTR icon-swap ternary into one helper | new `lib/direction.js`; call sites in `Gallery.jsx`, `Pagination.jsx`, `Home.jsx`, `PropertyDetail.jsx` |
| 1.5 | Extracted the consecutive-duplicate location collapse | new `lib/location.js`; used by `PropertyCard.jsx`, `PropertyDetail.jsx` |
| 1.6 | Extracted `toSearchParams` so the listings filter and the API client share one serializer | `lib/api.js`, `pages/Listings.jsx` |
| 1.7 | Windowed the pagination control (current ±2, first/last, `…` gaps) | `components/Pagination.jsx` |
| — | Documented the `RangeSlider` thumb-overlap ceiling (kept, per decision D1) | `components/RangeSlider.jsx` |
| 1.8 | **Skipped — measured, not worth it.** Lossless PNG re-compression saved 1.5% (23,175 B vs 23,540 B, AE=0). A real win needs WebP/SVG, which is a design task → Phase 3. | — |

### Phase 2 — the two structural findings

**2.1 — `TypeMultiSelect` rewritten to native `<details>`/`<summary>`** (`components/TypeMultiSelect.jsx`)
Replaced the hand-rolled `role="listbox"`/`role="option"` panel (which nested interactive checkboxes inside options — invalid ARIA) and its outside-click/Escape `useEffect` with a native disclosure. The browser now owns open/close and focus. `FilterBar.jsx` needed no change — the `{ types, value, onChange }` contract is unchanged.

**2.2 — Extracted the two shared form blocks** (senior-dev finding #2: ~199 duplicated lines across three forms)
- New `components/PersonFields.jsx` — the first/last/email/phone fieldset (`phoneOptional` switches the phone label).
- New `components/LocationCascade.jsx` — the governorate → district → village → basin cascade, owning the four queries and the reset-on-change rule (the part most likely to drift if copied). `available` and `required` props cover the two call-site variants.
- Rewired `pages/Entrust.jsx`, `pages/PropertyRequest.jsx`, `pages/Contact.jsx` to use them. `FilterBar` was deliberately left alone (different labels, wrappers, and `available=true`).

**2.3 — Route-level code splitting** (`App.jsx`)
`Home` stays eager (the landing route); `Listings`, `PropertyDetail`, `Contact`, `Entrust`, `PropertyRequest` are now `React.lazy` with a `<Suspense>` boundary and a `RouteFallback` that subscribes to i18n itself (so `App` stays unsubscribed).

---

## 2. Verified

- **Build passes.** `npm run build` → 1973 modules, no warnings.
- **Code splitting is real.** `dist/index.html` preloads the entry + one shared chunk; the entry contains `React.lazy` + dynamic `import()` for each route (confirmed in the minified output: `v.lazy(()=>…import(\`./Listings-….js\`)…)`). Each route emits its own chunk.
- **Dev server serves everything.** All five routes return 200; all seven changed/new modules transform 200.
- **i18n keys.** Every `t('…')` key in the changed files is defined in both `ar` and `en` (script-checked against the 142-key dictionary — 0 missing).
- **No unused imports** in the seven changed files (script-checked; there is no linter).
- **Contracts hold.** `FilterBar` → `TypeMultiSelect` props match; `Field`'s `cloneElement` contract (single child, injected `id`) is satisfied, and the ids match the backend error keys the focus logic looks up.

### Bundle effect

| | Phase 1 | Phase 2 |
|---|---|---|
| Entry JS | 368.80 kB | **311.81 kB** |
| Shared chunk (preloaded) | — | 23.94 kB |
| **Initial JS** | **368.80 kB** | **335.76 kB** (−33.0 kB, −9.0%) |
| Deferred route chunks | — | 32.16 kB |
| CSS | 41.55 kB | 41.72 kB |

The initial-load win is the deferred route code. The i18n/theme/`usePageTitle` code moved into a shared chunk that is still preloaded — it is needed by the shell anyway, so it is not wasted, but it is why the gzip win (111.13 → 106.34 kB) is smaller than the raw win.

---

## 3. Assumed — not verified

**There is no browser and no test tooling in this environment.** Everything below is reasoned from the code, not observed:

- That the lazy routes render correctly on navigation (no flash, no error).
- That the rewritten forms still submit, surface 422 field errors, and move focus to the first invalid field.
- That the `<details>` multi-select behaves acceptably (see the behaviour change below).
- That the pagination windowing renders correctly at the boundaries (page 1, last page, few pages).

The only automated check available was `npm run build` plus a dev-server HTTP smoke test. **A human should click through the five routes and the three forms before this ships.**

---

## 4. Deviations from the audit findings

1. **`TypeMultiSelect` is a behaviour change, not a pure refactor.** The audit implied the browser would handle outside-click dismissal. It does not — a native `<details>` stays open until the summary is clicked again. For a multi-select that is arguably better (you can tick several boxes without the panel closing), but it *is* a change and should be confirmed with the user.
2. **`Entrust` layout normalised slightly.** The cascade renders four fields as a fragment, so `plot_number` moved out of the old 3-column row into a 2-column grid. `PropertyRequest`'s layout is unchanged.
3. **Two audit claims were corrected** (recorded in the plan file): the Intl formatter cache is *not* premature (perf-engineer measured a 31× win — left in place), and the "location chain" duplication was overstated (the card and detail build different chains; only the consecutive-dup collapse is shared).

---

## 5. Risks & follow-ups

- **No behavioural verification** (section 3). Highest-priority follow-up.
- **`TypeMultiSelect` dismissal change** — confirm with the user.
- **Leftover dev server** on `127.0.0.1:5173` (PID 1526066) from an earlier session, still running. Harmless; kill it if it is in the way.
- **Phase 3 blocked on two decisions:** D2 — srcset approach (API variant map vs derived `-480` filenames; needs `api-designer`); D3 — whether demo images ship to production or are demo-only (needs `data-engineer`).
- **Perf findings #7–9 unmeasured** (universal `html *` transition, header `backdrop-blur`, hero `blur(72px)`). Do not touch without a browser trace.

---

## 6. Files touched

**New:** `src/lib/direction.js`, `src/lib/location.js`, `src/components/PersonFields.jsx`, `src/components/LocationCascade.jsx`
**Changed:** `vite.config.js`, `src/App.jsx`, `src/lib/i18n.jsx`, `src/lib/theme.js`, `src/lib/api.js`, `src/components/TypeMultiSelect.jsx`, `src/components/Pagination.jsx`, `src/components/RangeSlider.jsx`, `src/components/PropertyCard.jsx`, `src/components/Gallery.jsx`, `src/pages/Listings.jsx`, `src/pages/Home.jsx`, `src/pages/PropertyDetail.jsx`, `src/pages/Contact.jsx`, `src/pages/Entrust.jsx`, `src/pages/PropertyRequest.jsx`
