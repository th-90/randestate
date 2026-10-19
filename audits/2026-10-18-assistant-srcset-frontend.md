# Assistant — frontend `srcset`/`sizes` implemented (D2 frontend half, fix-plan 3.2)

**Date:** 2026-10-18 · **Agent:** assistant · **Scope:** `frontend/src` only
**Asks:** fix-plan 3.2 / Batch D frontend half. Unblocked by the backend `image_variants`
field shipped earlier the same day (`2026-10-18-assistant-image-variants.md`).
**Contract:** `2026-10-15-api-designer-responsive-images.md` — implemented as written, no deviations.

## What changed

| File | Change |
|---|---|
| `frontend/src/lib/image.js` | NEW — `srcSetFor(src, variants)`: looks the exact URL up in the API map, returns a `srcset` string or `undefined` (→ plain `src`, today's behaviour). Contract §2, verbatim |
| `frontend/src/components/PropertyCard.jsx:20-27` | `srcSet` + `sizes="(min-width:1024px) 357px, (min-width:640px) 50vw, 100vw"` |
| `frontend/src/components/Gallery.jsx` | New `image_variants` prop; main image `sizes="(min-width:1024px) 728px, 100vw"`, thumbnails `sizes="96px"` |
| `frontend/src/pages/PropertyDetail.jsx:90-95` | Passes `image_variants={property.image_variants}` to `Gallery` |

The `sizes` values are the api-designer's arithmetic from the real grid classes
(`Listings.jsx:115`, `Home.jsx:92`, `PropertyDetail.jsx:88`), not viewport measurements.

## Verified

- `npm run build` → clean, 1973 modules, all route chunks emitted (555 ms).
- Degradation paths hold by construction and were reasoned, not traced:
  real uploads → `image_variants` is `{}` (observed server-side on property 26) →
  `srcSetFor` returns `undefined` → no `srcSet` attribute → identical to today.
- No new i18n keys, no dependency changes, no other `<img>` of property images exists
  (full consumer set is PropertyCard + Gallery, per the contract's grep).

## Not verified / not done

- **No browser on this box** — that a given viewport actually selects the 480 file is
  reasoned from the `sizes` arithmetic, not observed. Same standing gap as the rest of
  the frontend work; the human smoke test covers it.
- **WebP swap (D3/3.1)** still open — the map is format-agnostic, so the swap needs
  no frontend change; the `-480` siblings ride the generator change.
- **No a11y work** — the 3 findings from `2026-10-15-accessibility-specialist-phase2-forms.md`
  remain queued separately.

## Bootstrap / design-stack check (asked alongside)

**Not needed — do not add it.** The frontend is a complete Tailwind v4 design system
(`index.css:1` `@import 'tailwindcss'`; `:24` `@theme` tokens; dark-mode token re-declaration).
`grep -rni bootstrap frontend/` → no hits in source, html, or package.json. Worse than
redundant: `index.css` defines its own `.card` (`:334`), `.btn` (`:351`), `.btn-secondary`,
`.btn-lg`, `.state-card`, `.overlay-btn` — **the exact class names Bootstrap ships** —
used 21× across the JSX. Bootstrap would collide on load and add a second design
language on top of the brand tokens. If the intent is a Bootstrap-*look*, that is a
redesign task (ux-designer), not a dependency install.
