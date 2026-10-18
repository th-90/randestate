# a11y fix round — assistant (findings 1–7 of the 2026-10-07 dark-mode audit)

Implements findings from `2026-10-07-accessibility-specialist-dark-mode-contrast.md`.
I did the editing; the specialist's numbers were the triage list and were
recomputed independently by me (see **Verified**).

## Changed

| # | Finding (severity) | File:line | Change | Introduced by |
|---|---|---|---|---|
| 1 | Hero glows paint over content (High) | `src/index.css:429-447` | `.hero { isolation: isolate }` + `z-index: -1` on `.hero::before/::after` — discs now sit behind content inside the hero's stacking context | this refresh |
| 2a | Footer newsletter error silent (High) | `src/components/Footer.tsx:93-98` | `role="alert"` on the error `<p>` (success path already had `role="status"`) | pre-existing |
| 2b | Focus effect cross-form (High) | `src/components/LeadForm.tsx:13,47-60` + `Footer.tsx:10` | `useLeadSubmit(path, idPrefix = '')`; focus lookup is `getElementById(idPrefix + firstField)`. Footer passes `'newsletter-'` (its input id is `newsletter-email`). Removes focus theft into page forms on `/contact`, `/entrust`, `/request`; keeps the 3.3.1 focus-move on the long forms | pre-existing (surfaced by this session's shared footer) |
| 3 | `.lede` 3.94:1 under glow-a (Med) | `src/index.css:90-92` | `--glow-a` light 0.35 → 0.20 (dark 0.45 left alone — already 5.65:1) | this refresh |
| 4 | Dark `.btn-inverse` boundary 2.02:1 (Med) | `src/index.css:157-165` | `.dark .btn-inverse { box-shadow: inset 0 0 0 1px var(--color-accent), var(--shadow-btn) }` — inset ring, so **no layout shift** vs light mode (a `border` would grow the button 2px). Deliberately not a shared rule: `#1d4ed8` vs light band is 1.30:1 | this refresh |
| 5 | Gallery swaps never announced (Med) | `src/components/Gallery.tsx:40-46` | `<p role="status" className="sr-only">{t('a11y.imageOf', …)}</p>` after the main `<img>`; reuses the existing key. Not on `<figure>` (would re-announce the whole gallery) | pre-existing |
| 6 | English toggle text unmarked (Med) | `src/components/Header.tsx:74-78` | wrapped in `<span lang="en">`, mirroring the existing `lang="ar"` branch | this session (EN/AR toggle) |
| 7 | Card focus outline clipped (Low) | `src/components/PropertyCard.tsx:16` | `focus-visible:outline-offset-[-3px]` — ring drawn inside the `overflow-hidden` card | pre-existing |

Findings **8** (`<main outline-none>` after route change) and **9**
(`color-mix()` fallbacks hardcode light) were **not** changed — see below.

## Verified

```console
$ npx tsc --noEmit        # clean
$ npm run build           # ✓ built in 574ms — dist/index-BisbzzoQ.css 38.12 kB, index-cxfnhDyt.js 357.27 kB
```

Built artifacts (grep on `dist/`):

- `isolation:isolate` and `z-index:-1` present; `.dark .btn-inverse{box-shadow:inset 0 0 0 1px …}` present; `outline-offset:-3px` compiled
- `--glow-a:#2563eb33` (α0x33 = 0.20, light) / `--glow-a:#2563eb73` (α0x73 = 0.45, dark)
- JS bundle: `id:newsletter-email-error,role:alert`, `/api/newsletter`,`newsletter-`, `span,{lang:en,…}`, `role:status,className:sr-only`

Contrast, recomputed by me (sRGB relative luminance, alpha compositing):

| Pair | Ratio | Needs | |
|---|---|---|---|
| `.lede #57534e` over glow-a 0.20 + `#dbeafe` | **4.84:1** | 4.5 | ✅ (was 3.94) |
| `.lede` over `#dbeafe` no glow | 6.25:1 | 4.5 | ✅ |
| h1 `#1c1917` under glow-a 0.20 | 11.09:1 | 4.5 | ✅ |
| dark ring `#60a5fa` vs band `#1e40af` / `#172554` | 3.43 / 5.78:1 | 3.0 | ✅ |
| dark ring vs own fill `#141922` | 6.93:1 | 3.0 | ✅ |
| btn-inverse label `#60a5fa` on `#141922` | 6.93:1 | 4.5 | ✅ |

## Deliberately not done

- **#8** — `<main className="outline-none">` (`src/App.tsx:120`): suppressing the
  focus ring on the route-change target is common deliberate practice and the
  specialist flagged it as *not a proven failure*. Dropping it puts a focus ring
  around the whole page after every navigation — a visual-design decision, not a
  mechanical fix. **Open product call.**
- **#9** — `color-mix()` opacity fallbacks: only fails on engines without
  `color-mix()` (all current browsers have it). Out of scope.
- **No browser, no assistive tech, no axe/playwright on this box** — every check
  above is static (build output + arithmetic). Nothing was verified by rendering,
  keyboard traversal, or a screen reader. Items needing a human with AT: #2
  (focus actually lands on `newsletter-email`), #5 (SR announces frame changes),
  #7 (ring visibly unclipped).
- Backend untouched this round; the MySQL `Access denied` block and the
  uncommitted-work note from `2026-10-07-handoff-assistant-to-project-owner.md`
  still stand.
