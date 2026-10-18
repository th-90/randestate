# Over-engineering audit — randestate frontend

**Agent:** senior-dev · **Date:** 2026-10-14 · **Mode:** read-only (no files edited)
**Scope:** `/home/admin/AGY/randestate/frontend/src` (23 files, 3,466 lines) + `index.css`, `vite.config.js`, `package.json`, `index.html`.
**Lens:** over-engineering — unnecessary abstraction, premature generalization, custom implementations that duplicate stdlib/platform/existing code, dead/unused code, duplication, and complexity paid against little value.

**Build check (ran):** `npm run build` → `✓ 1970 modules transformed`, `dist/assets/index-*.js 369.03 kB │ gzip 111.19 kB`, `dist/assets/index-*.css 41.55 kB │ gzip 7.72 kB`. `.gitignore:2` excludes `dist/`, so the local `dist/` build artifact is not tracked. No test/lint tooling is configured (`package.json:6-10` has only `dev`/`build`/`preview`; no `eslint`, `prettier`, `vitest`, `test` in `node_modules/.bin`), so build is the only automated check available.

---

## Summary

Ranked worst first. Severity here means "how much complexity can be safely removed / how much risk the current shape adds" — not runtime severity.

| # | Impact | Finding | Location |
|---|--------|---------|----------|
| 1 | **High** | `TypeMultiSelect` is a 106-line hand-rolled listbox whose ARIA is half-implemented and *less* correct than the native control it replaces; native `<select multiple>` or `<details>` + checkboxes is simpler and accessible | `components/TypeMultiSelect.jsx:54-105` |
| 2 | **High** | The shared-forms abstraction stops at the submit hook: ~199 lines are byte-identical between `Entrust` and `PropertyRequest`, and the identity fieldset is identical to `Contact`'s. The `useLeadSubmit`/`Field` extraction was applied to the wrong half | `pages/Entrust.jsx`, `pages/PropertyRequest.jsx`, `pages/Contact.jsx` |
| 3 | **Medium** | `RangeSlider` is ~81 lines + ~20 lines custom CSS for a dual-thumb control whose two number boxes already do the whole job; the overlapping-thumb stacking is fragile | `components/RangeSlider.jsx`, `index.css:397-408` |
| 4 | **Medium** | The i18n and theme stores are the same ~40-line singleton/subscriber/persistence pattern, written twice | `lib/i18n.jsx:395-445`, `lib/theme.js:34-87` |
| 5 | **Medium** | Array-aware query-param serialization is implemented twice (`queryString` and `apply()`) | `lib/api.js:154-173`, `pages/Listings.jsx:43-65` |
| 6 | **Low-Med** | Intl formatter cache rebuilds `JSON.stringify(options)` on every call and saves little — premature optimization | `lib/format.js:11-23` |
| 7 | **Low** | DLS location-chain assembly + consecutive-duplicate collapse duplicated between card and detail | `components/PropertyCard.jsx:12-24`, `pages/PropertyDetail.jsx:62-73` |
| 8 | **Low** | The "chevron by direction" rule is re-derived in four files | `Gallery.jsx:28-30`, `Pagination.jsx:15-17`, `Home.jsx:15`, `PropertyDetail.jsx:36` |
| 9 | **Low** | `localName()` and `localized()` are two names for one bilingual pick; `localName` is a thin wrapper over `localized` | `lib/i18n.jsx:465-480` |
| 10 | **Low** | Export surface noise: `STORAGE_KEY`, `THEME_STORAGE_KEY`, `subscribe`, `getTheme`, `subscribeTheme` are exported but only used in their own file | `lib/i18n.jsx:10,439`, `lib/theme.js:13,53,81` |

Nothing here is a security or data-loss defect; the code is correct and the comments show real care. The cost is maintenance surface, not behaviour.

---

## Detail

### 1. High — `TypeMultiSelect` reimplements a multi-select with wrong ARIA

`components/TypeMultiSelect.jsx:54-105` hand-builds a popover: a toggle button, an outside-click/Escape effect (`:16-40`), and a `role="listbox"` / `aria-multiselectable` panel (`:74-78`) whose rows are `<label role="option" aria-selected>` wrapping a native `<input type="checkbox">` (`:84-100`).

Two problems, both created by the custom build:

- **The ARIA pattern is half-implemented and mis-nested.** A `listbox` requires roving focus / arrow-key navigation and `aria-activedescendant`; here the only keyboard handling is `Escape` (`:27-31`). Each `role="option"` is a `<label>` containing an interactive `<input type=checkbox>` — an interactive control nested inside an option, which is not a valid listbox composition. A screen reader gets "listbox → option" announcements that the code never backs up. The native `<select multiple>` (already a platform feature) or a `<details><summary>` + a plain checkbox list is both shorter and correct — no custom roles, no outside-click effect, keyboard support for free.
- **It duplicates the outside-click handler.** `:21-25` (`mousedown`) is the same logic as `Header.jsx:28-34` (`pointerdown`) — including the inconsistent event name.

Net: ~106 lines of custom widget that costs more complexity **and** delivers worse accessibility than the platform control it shadows.

**Suggested simplification:** replace the panel with `<details>` + checkboxes (browser handles open/close, Escape, outside-click, and focus) and drop `role="listbox"`/`role="option"` entirely. If a compact closed-state summary is needed, keep the toggle button but render the options as a labelled `<fieldset>` of checkboxes, not `role="option"`.

### 2. High — the forms abstraction stopped halfway: fields are copy-pasted

The design comment on `LeadForm.jsx:5-10` claims shared machinery for "the four lead forms". In fact only the *submit* path is shared (`useLeadSubmit`, `Field`, `FormError`, `SuccessBanner`). The field markup itself is duplicated:

- `Entrust.jsx` (267 lines) and `PropertyRequest.jsx` (294 lines) share **199 identical lines** (verified: `comm -12 <(sort Entrust.jsx) <(sort PropertyRequest.jsx)` → 199). The governorate/district/village/basin cascade blocks (`Entrust.jsx:127-215` vs `PropertyRequest.jsx:131-223`) are essentially identical, including the identical cascade-reset `onChange` handlers (`Entrust.jsx:133-141,158-160,178` vs `PropertyRequest.jsx:151-159,177-179,195`).
- The first/last/email/phone fieldset is byte-identical between `Contact.jsx:44-89` and `Entrust.jsx:80-125` except one label (`phoneOptional` vs `phone`) — confirmed by diff, only line 37 differs. `PropertyRequest.jsx:84-129` is the same block again.

So the name/email/phone group occurs **three times** and the location cascade **twice** (plus `FilterBar.jsx` is a third, read-only consumer of the same cascade queries). By the "wait for the third occurrence" rule, both are past the threshold.

**Suggested simplification (small, not a form framework):**
- Extract a `LocationCascade` component taking `{ value, onChange, available }` — it encapsulates the four queries (`queries.js:60-85`) and the reset-on-change handlers, which is the genuinely tricky, genuinely repeated part. `Entrust`/`PropertyRequest` then pass their form slice and `available={false}`; `FilterBar` passes `available={true}`.
- Extract a `PersonFields` component for the identity fieldset (used 3×).
- Do **not** build a schema-driven form generator — that is the over-engineering trap in the other direction.

The trade-off paid: a small amount of prop-threading in exchange for deleting ~120 lines of copy and, more importantly, removing three places for the cascade reset logic to drift.

### 3. Medium — `RangeSlider` is custom complexity the number inputs already cover

`components/RangeSlider.jsx:8-82` builds a dual-thumb slider from two stacked native range inputs sharing one track, plus a typeable number box at each end, plus the track drawn in markup (`:42-46`), plus matching CSS with `pointer-events` juggling (`index.css:397-408`). The clamping logic lives in `setMin`/`setMax` (`:19-25`).

The two number inputs (`:31-41`, `:68-78`) are the actual source of truth and provide full keyboard/type accessibility. The slider adds ~81 component lines + ~20 CSS lines + the split-brain interaction where the later range input in DOM order wins when thumbs overlap — a known fragile pattern with no z-index management here.

**Suggested simplification:** decide whether the slider earns its keep. If the price/area filter is fine as two number inputs, delete `RangeSlider.jsx`, its CSS, and the two `<RangeSlider>` call sites (`FilterBar.jsx:218-252`) and let the existing number inputs stand. If the slider is a deliberate UX requirement, keep it but note the thumb-overlap ceiling in a `ponytail:` comment, per house style. This is the one finding most likely to be a product decision rather than a code decision — flagging it, not assuming.

### 4. Medium — i18n and theme are the same store, written twice

`lib/i18n.jsx` and `lib/theme.js` are structurally the same singleton: module `let`, a `Set` of subscribers, `get`/`set` that persists to `localStorage` in a `try/catch`, a document side-effect applied at module load, and a `useSyncExternalStore` hook.

- `i18n.jsx:395-445` (subscribers, `setLang`, `subscribe`) ↔ `theme.js:34-87` (subscribers, `setTheme`, `subscribeTheme`).
- Both `readStored*` helpers guard `localStorage` the same way (`i18n.jsx:397-403`, `theme.js:15-22`).

The patterns are justified individually (module store avoids a Context provider and avoids re-rendering the whole tree — better than `react-i18next` or `next-themes` here, so I am *not* recommending a dependency). But the plumbing is duplicated, and the two copies have already drifted cosmetically (`subscribe` vs `subscribeTheme`, `applyDocumentLang` vs `applyTheme`).

**Suggested simplification (optional):** a ~20-line `createPersistentStore({ key, initial, apply })` returning `{ get, set, subscribe, useStore }`, instantiated twice. This is the one place I'd normally invoke "wait for the third occurrence" — there are only two — so treat it as a judgement call: extract if a third store is plausible, otherwise leave it and just accept two 40-line files. I lean **leave it for now**, and this finding is the weakest of the four mediums.

### 5. Medium — query-param serialization implemented twice

`lib/api.js:154-173` (`queryString`) and `pages/Listings.jsx:43-65` (`apply`) both loop `Object.entries`, skip `undefined`/`''`, and special-case arrays with `append`. They differ only in that `apply` also drops `page === 1` (`Listings.jsx:52-54`) and writes to `URLSearchParams` for the router.

**Suggested simplification:** export one `toSearchParams(params)` from `lib/api.js` (or a small `lib/params.js`) that both call; `apply` then adds only the `page===1` default-dropping on top. Removes the duplicate array-handling, which is the part most likely to be fixed in one place and not the other.

### 6. Low-Med — the Intl formatter cache is premature and self-defeating

`lib/format.js:11-23` caches `Intl.NumberFormat` instances in a `Map` keyed by `` `${locale()}|${JSON.stringify(options ?? {})}` ``. `dateFormatters` gets the same treatment (`:25,77-86`).

`formatPrice` (`:55-57`) and `formatArea` (`:41-53`) call `numberFormatter({ ... })` with a **freshly allocated options object**, so every call performs a `JSON.stringify` to compute the key — for a per-card render, that string work can cost more than just constructing the formatter. `Intl.NumberFormat` construction is not expensive enough at this call volume (a page of cards) to justify the cache.

**Suggested simplification:** call `new Intl.NumberFormat(locale(), options)` inline; if a cache is genuinely wanted later, key it on primitive args (`locale`, `maximumFractionDigits`) rather than a stringified object. Deletes ~20 lines.

### 7. Low — DLS location chain assembled twice

`PropertyCard.jsx:12-24` and `PropertyDetail.jsx:62-73` both build the governorate→…→neighborhood chain and both apply the identical consecutive-duplicate collapse (`PropertyCard.jsx:23` `.filter((part, i, parts) => part !== parts[i - 1])` vs `PropertyDetail.jsx:73` `.filter((tile, i, tiles) => tile.value !== tiles[i - 1]?.value)`), with near-identical comments about seeded repeats.

**Suggested simplification:** one helper, e.g. `dedupeChain(property)` returning the ordered list of localized parts; the card joins it, the detail maps it to tiles.

### 8. Low — directional-arrow rule re-derived four times

The rule "next/forward points left under RTL" is re-implemented independently in `Gallery.jsx:28-30`, `Pagination.jsx:15-17`, `Home.jsx:15`, and `PropertyDetail.jsx:36`. Each is one line, but the rule is a single design decision and the next person who inverts or extends it has four places to find. A tiny `useDirectionalIcons()` (or two exported constants) would centralize it. Low because the cost of a drift here is cosmetic.

### 9. Low — `localName` and `localized` are one concept

`i18n.jsx:465-471` (`localName(item)`) is exactly `localized(item?.name_ar, item?.name_en)` from `:478-480`. Two public names for one operation invites callers to pick the wrong one.

**Suggested simplification:** keep `localized(ar, en)` as the primitive and inline `localName` at its 9 call sites, or keep only `localName` and have `localized` be the primitive it delegates to. Either way, one fewer exported name.

### 10. Low — unused export surface

`STORAGE_KEY` (`i18n.jsx:10`), `subscribe` (`i18n.jsx:439`), `THEME_STORAGE_KEY` (`theme.js:13`), `getTheme` (`theme.js:53`), and `subscribeTheme` (`theme.js:81`) are `export`ed but referenced only within their own module (verified by grep across `src/`). `getTheme`/`subscribeTheme` must be *passed* to `useSyncExternalStore` but do not need to be exported. Dropping the `export` keyword is a one-word change per symbol and shrinks the module's public contract.

---

## Checked — no problem found (so the next reviewer doesn't re-derive)

- **Custom i18n store instead of a dependency/Context — justified.** `i18n.jsx:483-487` uses `useSyncExternalStore`, so only components that call `useI18n()` re-render on toggle; `t()` read from module state is safe in non-React code (`usePageTitle.js:10`, `format.js:3`, `api.js:104,122`). A Context provider or `react-i18next` would be heavier, not lighter. The 487-line file is ~380 lines of dictionary data, not code.
- **Custom theme store — justified for the same reason**, and the pre-paint `applyTheme()` at module load (`theme.js:51`) is a deliberate, documented trade.
- **`Field` + `cloneElement` (`LeadForm.jsx:63-85`) — safe as used.** All children are bare `<input>/<select>/<textarea>` that carry no `id`/`aria-*` of their own, so only `id`, `aria-invalid`, `aria-describedby` are injected and `value`/`onChange` survive. It's ~20 lines that avoid repeating aria wiring at every field. Not over-engineered at this scale.
- **`ErrorBoundary` / `SkipLink` / `RouteFocus` (`App.jsx:25-110`) — justified**, not abstraction for its own sake: the class boundary is required (hooks can't live in a class), and splitting `SkipLink`/`RouteFocus` keeps `App` from subscribing to the language store. The explanatory comments match the code.
- **`api.js` `request`/`unwrap`/`queryString` split — good.** Envelope unwrapping is handled at the one boundary, exactly as the 2026-10-05 review recommended; per-call sites do not touch `.data`.
- **`queries.js` key factory + `staleTime` policy (`:4-18,47,56,92`)** — standard react-query, no premature layering.
- **`Listings` URL-as-source-of-truth + out-of-range clamp (`:80-110`)** — added complexity that earns its keep (back/forward and shared links work); not YAGNI.
- **RTL strategy** (logical utilities, `dir="rtl"` on the header, `.num` LTR isolate, units rendered outside it) — deliberate and documented; not a candidate for simplification.
- **No dead files.** Every one of the 23 source files is imported (verified by grep reachability from `main.jsx`).

---

## What I did not do / trade-offs

- **I did not count the dictionary entries or flag `i18n.jsx` for size.** The bulk of that file is translation strings, which are data. Collapsing them behind a library would be over-engineering, not a fix.
- **I did not propose a generic form engine, schema, or config-driven renderer** despite finding #2. That would trade one kind of over-engineering (duplicated markup) for a worse one (a bespoke framework). The recommended fix is two small components, not a system.
- **Finding #4 (store duplication) I explicitly leave as optional.** Two occurrences do not meet the "extract on the third" bar in this codebase's own style, and the two copies are individually clear.
- **Finding #3 (RangeSlider) may be a product decision, not a code decision.** I flagged it and gave the delete path, but I did not assume the slider is unwanted.
- **No browser was run.** All findings are from reading code and running the build; the TypeMultiSelect ARIA claim (#1) and the RangeSlider overlap claim (#3) are reasoned from the code and the ARIA spec, not from a screen-reader session. That verification belongs to `accessibility-specialist` if the fix is to be confirmed.
- **I did not run a linter or tests because none are configured** (`package.json:6-10`); `npm run build` is the only check I could execute, and it passes.
- **No handoff filed.** Every finding is frontend-owned code I can cite directly; none crosses a department boundary. The ARIA item in #1 overlaps `accessibility-specialist`'s remit but is a frontend code change, so it does not warrant a handoff — if #1 is actioned, a confirmation pass from that specialist would be prudent, but it is not a blocker I am transferring.
