# Handoff — UX/Design → frontend-engineer

**Task:** Bolder modern visual refresh + class-based dark mode for `randestate/frontend`, design and code owned by `ux_designer`, tokens-first, accessibility non-negotiable (owner-approved: "Bolder refresh" + "Yes, add dark mode").
**State:** `partial` — design system, dark mode and all component restyles are built and statically verified; **no browser was available, so nothing has been seen rendered.**

## Changed

| File | Change |
|---|---|
| `frontend/src/index.css:10` | `@custom-variant dark (&:where(.dark, .dark *))` — class-bound dark variant (zero `dark:` utilities used; mechanism is token re-declaration) |
| `frontend/src/index.css:24-104` | `@theme`: semantic colour tokens, shadows, gradients, glows, type ramp, RTL-aware leading |
| `frontend/src/index.css:112-154` | Unlayered `.dark` block re-declaring every semantic token + `color-scheme: dark` |
| `frontend/src/index.css:156-225` | Base: `scroll-padding-top`, global `:focus-visible`, CTA-band focus override, `.num` LTR isolate (kept), reduced-motion rules |
| `frontend/src/index.css:227-480` | 44 component classes in `@layer components` (type ramp, `.card`, buttons, nav, forms, banners, state cards, `.hero`, `.cta-band`, `.header-scrolled`, `.overlay-btn`) |
| `frontend/src/lib/theme.ts` | **New** — module-load theme application, `localStorage` + `prefers-color-scheme` init, `useSyncExternalStore` store, `theme-color` read from the `--color-canvas` token |
| `frontend/src/main.tsx:5` | `import './lib/theme'` before `./App` (pre-mount) |
| `frontend/index.html:7` | `theme-color` → `#f6f5f1` |
| `frontend/src/lib/i18n.tsx:28,209` | `'theme.label'` in both languages (131 keys each) |
| `frontend/src/components/Header.tsx:37-38,43,79-91` | Glass header + `.header-scrolled` scroll state; Sun/Moon toggle with `aria-label`/`aria-pressed`; `min-h-16 min-w-0` preserved; toggles kept outside the collapsible menu |
| `frontend/src/pages/Home.tsx:15,19-36,44-86,92-114` | Hero band, opaque eyebrow, `.display` h1, 3-CTA row, direction-aware view-all, `.state-card` loading/error/empty, mid-page CTA band |
| `frontend/src/components/PropertyCard.tsx:15-38,69` | `.card.card-hover`, semantic colours, price `text-accent`, badge `accent-solid`/`on-accent` |
| `frontend/src/components/Footer.tsx:33-51,89-91,102` | `bg-surface`, token colours, `.field-success` |
| `frontend/src/components/Gallery.tsx:17,38,45,53,72` | `.overlay-btn` arrow chips, `surface-2` wells, `accent-solid` active thumb |
| `frontend/src/components/Pagination.tsx:34,46-50,60` | Token colours, `min-h-11` touch targets |
| `frontend/src/components/LeadForm.tsx:99,119-121` | `.banner-error` / `.banner-success` replace hard-coded red/green |
| `frontend/src/pages/Listings.tsx:65-105` | `.page-title`, `.banner-error`, `.state-card` states, token live-region |
| `frontend/src/pages/PropertyDetail.tsx:18,30,45-55,62,81,91,104,123` | Direction-aware back icon, `.state-card` error, `.heading-3` sections, token sidebar |
| `frontend/src/pages/Contact.tsx:38-39` | `.page-title` + `.lede` |
| `frontend/src/pages/Entrust.tsx:53-54` | `.page-title` + `.lede` |
| `frontend/src/pages/PropertyRequest.tsx:58-59,138-139,163-164` | `.page-title` + `.lede`; `.range-group` fieldsets |
| `frontend/src/App.tsx:30-31,71,86` | `.page-title` error/404, skip link on `accent-solid`/`on-accent` |

Read-only: `FilterBar.tsx` (already token-driven via `.card`/`.input`/`.btn`), `lib/api.ts`, `lib/queries.ts`, `lib/format.ts`.

## Verified

```
$ npx tsc --noEmit
tsc: CLEAN (exit 0)

$ npm run build
dist/index.html                   0.76 kB │ gzip:   0.48 kB
dist/assets/index-CGSUCYWy.css   37.92 kB │ gzip:   7.10 kB
dist/assets/index-CwvldAgN.js   357.06 kB │ gzip: 108.25 kB
✓ built in 466ms

$ grep -rnP "[\x{0600}-\x{06FF}]" src --include='*.tsx' --include='*.ts' | grep -v 'src/lib/i18n.tsx' | grep -v name_ar
(no output — no Arabic literals outside i18n)

$ <i18n key parity script>
ar keys: 131 en keys: 131 · only in ar: [] · only in en: [] · PARITY: PASS

$ grep -rnE '(stone|sand|zinc|slate|gray|neutral|emerald|amber|white|black)-[0-9]+|#[0-9a-fA-F]{3,8}' src --include='*.tsx' | grep -v 'border-on-accent'
(no output — no raw palette/hex in components)

$ node /tmp/opencode/contrast.mjs
ALL PAIRS PASS        # 83 pairs, both modes (output in the audit)

$ grep -o 'var(--shadow-[a-z-]*)' dist/assets/*.css | sort | uniq -c
      2 var(--shadow-btn)
      3 var(--shadow-card)
      1 var(--shadow-card-hover)
      1 var(--shadow-header)
```

Layer order in dist (proves utilities beat component classes): `@layer properties@66 → theme@1431 → base@4128 → components@8376 → utilities@22636`.

**Not run — no browser in this environment:** visual rendering, keyboard/tab order, screen reader, RTL rendering, dark-mode flash on load, zoom to 200%, real image loading, the four live forms against the API.

## Not done / do not redo

**Deliberately not done:**
- **No live `prefers-color-scheme` listener** after the user has chosen a theme — the stored choice is authoritative. Adding one needs a tri-state (follow-OS / force-light / force-dark) first; a binary listener would let the OS override a deliberate choice.
- **No reset button in the Listings empty state** — the FilterBar's reset sits directly above it; copy-only was in scope.
- **No `scroll-behavior: smooth`** — keeps `RouteFocus`'s `scrollTo(0,0)` and reduced-motion behaviour deterministic.
- **`btn-secondary` keeps Tailwind's inlined `shadow-sm`** — no dark variant was designed for it; borders carry separation. This is the only intentionally inlined shadow left in the build.
- **No `dark:` utilities anywhere** — theming runs through the `.dark` token block on purpose, so a component never needs a twin class.
- **No new dependencies, no API/query/routing/form-submit changes.**

**Do not redo:**
- **Do not `@apply shadow-card`/`shadow-btn` or use `shadow-*` utilities for these tokens** — Tailwind v4 inlines the token's *light* value at build time, which silently kills the `.dark` overrides. That was the worst bug in this task (audit Finding 1); the fix is `box-shadow: var(--shadow-x)` or an existing class (`.card`, `.header-scrolled`, `.overlay-btn`).
- **Do not move component classes out of `@layer components`** — utility overrides (`btn btn-lg`, `nav-link block py-2.5`, `min-h-11`) depend on that layer order.
- **Do not re-declare the same key in only one i18n language** — `en: Record<StringKey, string>` makes `tsc` fail.
- **Do not "fix" the eyebrow back to a translucent accent pill** — it measured 3.62:1 over the hero's `brand-100` stop; opaque is the fix (audit Finding 2).
- The `@custom-variant dark` registration looks unused (0 `dark:` utilities) — it exists so a future `dark:` utility targets the class instead of the OS media query. Keep it.

**Open questions for frontend-engineer:**
1. Does the stored dark theme flash one light frame on a cold load? `theme.ts` runs at module load, but a browser that paints before deferred modules could show light first — needs a throttled-network test; if it flashes, the fix is an inline `<head>` snippet (a second copy of the decision logic — decide deliberately).
2. Do the `color-mix()` alpha fills (`bg-canvas/80`, `bg-accent/10`, `surface/90`) render correctly in your target browsers? Lightning CSS emits a literal light-value fallback for pre-`color-mix` engines, which would look wrong in dark mode there.
3. Is the Arabic company name + logo still wrapping cleanly at 320px, and does the direction-aware arrow set read correctly to a native Arabic speaker?

## Evidence

- Full spec, contrast tables (83 pairs with hex + ratio), findings and verification: `audits/2026-10-07-ux-designer-modern-refresh.md`
- Contrast calculator: `/tmp/opencode/contrast.mjs` (output: `/tmp/opencode/contrast-out.txt`)
- Finding 1 before/after greps, layer-order offsets and button byte offsets: cited inline in the audit's Detail section
