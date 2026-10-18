# Accessibility audit — visual refresh, dark mode, and contrast recalculation

**Scope:** `randestate/frontend` after the 2026-10-07 modern refresh + dark mode.
Read-only review: no source file was edited.
**Standard:** WCAG 2.2 Level AA (criteria cited per finding). No legal-compliance claim.
**Date:** 2026-10-07 · **Agent:** `accessibility-specialist`

---

## Method — what actually ran

| | |
|---|---|
| **Automated scanner** | **None.** No axe / pa11y / lighthouse / playwright / puppeteer / chromium is installed. `$ ls node_modules/.bin` → `jiti nanoid rolldown tsc vite`. `package.json` contains no a11y tooling. **Zero scanner results back any claim below.** |
| **Contrast** | Own calculator, `/tmp/opencode/a11y/contrast.mjs` — **156 pairs**, WCAG 2.x relative luminance, sRGB alpha compositing. Inputs hand-transcribed from `src/index.css:30-154`. Second pass `/tmp/opencode/a11y/contrast2.mjs` for the glow-over-content case (both fg *and* bg composited). Scratch files, not committed. |
| **Static reading** | `src/index.css` (483 lines, full), `src/App.tsx`, `src/components/{Header,Footer,LeadForm,Gallery,PropertyCard,Pagination}.tsx`, `src/pages/{Home,Listings,PropertyDetail,Contact,Entrust,PropertyRequest}.tsx`, `src/lib/{i18n.tsx,theme.ts,usePageTitle.ts,format.ts}`, `index.html`, `dist/assets/index-CGSUCYWy.css` (built output). |
| **Asset check** | `public/logo.png` decoded with `/tmp/opencode/a11y/png.mjs` (custom PNG decoder): 256×256 RGBA, ~10 % opaque, opaque-pixel luminance range 0.214–0.550 → visible on the dark header. |
| **Baseline** | `audits/2026-10-05-accessibility-specialist-frontend.md` — all 17 findings re-checked against current code (§ Regression sweep). |

**Keyboard, screen-reader, zoom and reflow testing: not performed.** There is no
browser in this environment. Every item in § Not verified carries that caveat.

---

## Summary — worst first

| # | Severity | SC | Finding | Location |
|---|---|---|---|---|
| 1 | **High** | 1.4.3, 1.4.11 | Hero glow `::after` paints **on top of** the hero content — CTA button text drops to **2.41:1** (light) / **4.02:1** (dark) on narrow viewports | `src/index.css:429-459`, `src/pages/Home.tsx:20` |
| 2 | **High** | 4.1.3, 2.4.3 | Newsletter error is silent on 3 routes and **steals focus to an unrelated form** on 3 others | `src/components/Footer.tsx:93-97`, `src/components/LeadForm.tsx:47-53` |
| 3 | Medium | 1.4.3 | Hero `.lede` sits over glow-a → **3.94:1** (light, narrow viewport) | `src/index.css:90,445-451`, `src/pages/Home.tsx:25` |
| 4 | Medium | 1.4.11 | Dark `.btn-inverse` fill vs CTA band = **2.02:1 / 1.20:1** (needs 3:1) — light passes | `src/index.css:349-352,461-464` |
| 5 | Medium | 4.1.3 | Gallery image swap has no announcement; identical `alt` on every frame | `src/components/Gallery.tsx:39`, `src/pages/PropertyDetail.tsx:65` |
| 6 | Medium | 3.1.2 | Word `English` rendered without `lang="en"` inside `lang="ar"` document | `src/components/Header.tsx:74-76` |
| 7 | Low | 2.4.7 | Property-card focus outline is clipped by `overflow-hidden`; degrades to a 4 px lift | `src/components/PropertyCard.tsx:15-16`, `src/index.css:177-181,332-336` |
| 8 | Low | 2.4.7 | `<main outline-none>` suppresses the indicator after every route change | `src/App.tsx:120`, `src/App.tsx:106-107` |
| 9 | Low | 1.4.11 | Opacity-modifier utilities ship hardcoded **light** fallbacks for engines without `color-mix()` | `src/components/Header.tsx:37,112`, built CSS |

**Regression vs 2026-10-05:** 16 of 17 prior findings are fixed; 1 is partially
fixed (that remainder is finding #2 below). No prior finding has regressed.

---

## Detail

### 1. High — the hero's decorative glow paints over the hero content

**SC 1.4.3 Contrast (Minimum)** and **SC 1.4.11 Non-text Contrast**, Level AA.

**The mechanism (statically verifiable).**

- `src/index.css:429-433` — `.hero { position: relative; overflow: hidden; }`.
  No `z-index`, no `isolation`. `grep -n "z-index\|isolation" src/index.css` →
  **no matches anywhere in the file.** So `.hero` is *not* a stacking context.
- `src/index.css:436-443` — `.hero::before, .hero::after { position: absolute; }`,
  no `z-index` → stack level 0.
- `src/pages/Home.tsx:20` — the content wrapper `<div className="relative …">`
  is also stack level 0.

CSS 2.1 Appendix E, §E.2: positioned descendants with `z-index: auto` paint in
**tree order**. `.hero`'s children in tree order are `::before` (glow-a), the
content `div`, then `::after` (glow-b). Therefore:

- **glow-a paints *below* the content** — it tints the background under the text.
- **glow-b paints *above* the content** — it washes over the h1, the lede, all
  three hero buttons, and the focus rings on them.

The comment at `src/index.css:435` says *"Decorative depth only"*. It is not
decorative where it overlaps content.

**The numbers.** glow-b: light `rgb(214 197 155 / 0.55)` (`src/index.css:91`),
dark `rgb(96 165 250 / 0.16)` (`src/index.css:153`); geometry
`src/index.css:453-459` — `26rem` disc, `bottom:-10rem`, `inset-inline-end:-5rem`,
`filter: blur(72px)`.

Applying glow-b to **both** the foreground and the background (it sits on top of
both) — output of `/tmp/opencode/a11y/contrast2.mjs`:

| Element | Baseline | Light @0.55 | Dark @0.16 | Threshold |
|---|---|---|---|---|
| `.btn` primary, white on `#1d4ed8` | 6.70:1 | **2.41:1** | 5.17 → **4.02:1** | 4.5 |
| `.eyebrow` pill, white on `#1d4ed8` | 6.70:1 | **2.41:1** | **4.02:1** | 4.5 |
| `.btn-secondary` label, `#1c1917` on `#ffffff` | 17.49:1 | **3.29:1** | n/a (dark fill is `#141922`, unaffected) | 4.5 |
| `.btn-secondary` border `#8b857a` vs hero bg | 3.00:1 | **1.61:1** | 3.67:1 | 3.0 |
| `.lede` `#57534e` on `#dbeafe` | 6.25:1 | **3.06:1** @0.35 | **6.69:1** | 4.5 |
| `:focus-visible` ring `#2563eb` vs hero bg | 4.24:1 | **1.96:1** | 5.14:1 | 3.0 |
| `.display` h1 `#1c1917` on `#dbeafe` | 14.33:1 | **2.99:1** @0.55 | 10.45:1 | 4.5 |

**Where it bites (geometry, not yet measured).** Disc centre = `(heroW − 128px,
heroH − 48px)`; core radius `208px` + `blur(72px)` ≈ `280px` reach.

- 375 px viewport: hero button row is ≈ **102 px** from the centre → inside the
  core → full 0.55 alpha. The lede is ≈ 234 px out → in the blur ramp (≈0.35).
- 1440 px viewport: the button row is ≈ **598 px** away → outside reach.

So this is a **narrow-viewport failure**; desktop is unaffected.

**Not statically verifiable:** the exact alpha at each glyph on each real
viewport. Requires rendering at 320 / 375 / 768 / 1280 px.

**Fix — one place, fixes every call site:**

```css
/* src/index.css:429 */
.hero {
  position: relative;
  isolation: isolate;      /* ← add: makes .hero a stacking context */
  overflow: hidden;
  background-image: var(--gradient-hero);
}
/* src/index.css:436 */
.hero::before,
.hero::after {
  …
  z-index: -1;             /* ← add: paints both glows above .hero's background, below all content */
}
```

`isolation` is required — without it, `z-index: -1` on the pseudos would push
them behind whatever ancestor *is* the stacking context, potentially behind
adjacent sections.

**Do not** take the alternative of dropping `--glow-b` to α0.15 / α0.08: it
would clear 1.4.3 but throws away the effect. The z-index fix costs nothing
visually except putting the glows where the comment says they belong.

> ⚠️ `Home.tsx:20`'s `relative` is what currently keeps glow-a *behind* the
> content. Deleting it (or a designer moving the wrapper) flips glow-a on top of
> the text too. The `isolation` + `z-index:-1` fix removes that dependency.

---

### 2. High — newsletter errors are silent on most pages, and steal focus on three

**SC 4.1.3 Status Messages** (AA) and **SC 2.4.3 Focus Order** (A); touches
**SC 3.3.1 Error Identification** (A).

**What the code does.**

- `src/components/Footer.tsx:19` — `const error = fieldErrors.email ?? formError;`
- `src/components/Footer.tsx:93-97` — the error renders as
  `<p id="newsletter-email-error" className="field-error">` with **no `role`,
  no `aria-live`**.
  Compare every other error surface in the app, all of which do announce:
  `src/components/LeadForm.tsx:99` (`role="alert"`), `src/pages/Home.tsx:62`,
  `src/pages/Listings.tsx:73`. The *success* path at `Footer.tsx:89` correctly
  has `role="status"` — the error path is the odd one out.
- `src/components/LeadForm.tsx:47-53` — the focus effect:

  ```ts
  const firstField = Object.keys(fieldErrors)[0];
  if (firstField) { document.getElementById(firstField)?.focus(); }
  ```

  The key is the **API field name** (`email`, from `LeadForm.tsx:30-33`), but
  the footer input's id is **`newsletter-email`** (`Footer.tsx:73`).

**Two failure branches:**

| Route | `getElementById('email')` | Result |
|---|---|---|
| `/`, `/properties`, `/properties/:slug` — no `id="email"` exists (`grep -rn 'id="email"' src/pages/Home.tsx src/pages/Listings.tsx src/pages/PropertyDetail.tsx` → **none**) | `null` → `?.focus()` no-ops | Focus stays on Subscribe; error appears with **no announcement** → **4.1.3** |
| `/contact` (`Contact.tsx:69`), `/entrust` (`Entrust.tsx:84`), `/request` (`PropertyRequest.tsx:89`) all render `<Field id="email">` | finds that input | Focus is **stolen from the footer's Subscribe button into an unrelated form** further up the page → **2.4.3** |

The `aria-describedby` wiring is correct (`Footer.tsx:81` → `newsletter-email-error`),
but because focus never moves *into* the input, most screen readers will not
re-read the description until the user focuses that field again.

**Fix — smallest, in `src/components/Footer.tsx` only:**

```tsx
{/* src/components/Footer.tsx:93-97 */}
{error && (
  <p id="newsletter-email-error" role="alert" className="field-error">
    {error}
  </p>
)}
```

(or render `<FormError message={error} />`, which already carries `role="alert"`
at `LeadForm.tsx:99`.)

**Separately — the focus effect needs scoping.** `LeadForm.tsx:47-53` must
target a field belonging to *the form that submitted*, e.g. have `useLeadSubmit`
take an id prefix so the footer passes `newsletter-`. **Do not simply delete the
effect**: on Contact/Entrust/Request it is what makes 3.3.1 work for those forms.

**Product decision required:** for the footer, focus should stay on the control
the user is using → announce-only (`role="alert"`), no focus move. Keep the
focus-move behaviour for the three long forms. That split is a design choice, not
a code defect.

---

### 3. Medium — hero `.lede` falls below 4.5:1 under glow-a (light mode, narrow viewports)

**SC 1.4.3 Contrast (Minimum)**, Level AA.

glow-a (`src/index.css:445-451`: `24rem` disc, `top:-7rem`,
`inset-inline-start:-6rem`) is `::before`, so it paints **below** the content —
it changes the *background* under the text.

- Token: light `rgb(37 99 235 / 0.35)` (`src/index.css:90`); dark `rgb(37 99 235 / 0.45)`
  (`src/index.css:152`).
- Text: `.lede` → `color: var(--color-ink-muted)` `#57534e`
  (`src/index.css:264-268`), rendered at `src/pages/Home.tsx:25`.

Computed (`contrast.mjs`):

| Background | Ratio | Needs |
|---|---|---|
| hero `brand-100 #dbeafe`, no glow | 6.25:1 | 4.5 ✅ |
| glow-a α0.35 over `#dbeafe` → `#9bbbf7` | **3.94:1** | 4.5 ❌ |
| glow-a α0.30 → `#a4c1f8` | **4.20:1** | 4.5 ❌ |
| glow-a α0.25 → `#aec8f9` | 4.52:1 | 4.5 ✅ |
| glow-a α0.20 → `#b7cffa` | 4.84:1 | 4.5 ✅ |
| dark, glow-a α0.45 over `#0d1b33` → `#183b86` | 5.65:1 | 4.5 ✅ |

Geometry: glow-a centre `(96px, 80px)` from the hero's top-start, core radius
`192px` + 72 px blur ≈ `260px` reach. On a 375 px viewport the `.lede` block
centre is ≈ **147 px** from that centre → inside the core. On desktop ≈ 500 px →
outside. **Light mode + narrow viewport only.**

The h1 `.display` (`#1c1917`, `src/index.css:236-241`) also sits inside the
disc but measures **9.03:1** at α0.35 → passes, no action.

**Fix — one token:**

```css
/* src/index.css:90 */
--glow-a: rgb(37 99 235 / 0.20);   /* was 0.35 → 4.84:1 with margin */
```

Dark keeps `0.45` (5.65:1 ✅) — note this makes the two themes' glow strengths
unequal; flag to `ux-designer` if parity matters.

Alternative that keeps α0.35: `.hero .lede { color: var(--color-ink); }` → 9.03:1,
but it flattens the type hierarchy. Design call.

---

### 4. Medium — dark mode: `.btn-inverse` has no discernible boundary on the CTA band

**SC 1.4.11 Non-text Contrast**, Level AA. **A dark-mode-only regression.**

- `src/index.css:349-352` — `.btn-inverse { @apply … bg-surface … text-accent … }`
- `src/index.css:461-464` — `.cta-band { background-image: var(--gradient-cta); }`

| | band | fill | ratio | Needs 3:1 |
|---|---|---|---|---|
| Light worst stop | `#2563eb` | `#ffffff` | **5.17:1** | ✅ |
| Light best stop | `#1e40af` | `#ffffff` | **8.72:1** | ✅ |
| **Dark worst stop** | `#1e40af` | `#141922` | **2.02:1** | ❌ |
| **Dark band end** | `#172554` | `#141922` | **1.20:1** | ❌ |

Hover (`bg-surface-2` `#1d2431`) is worse. The label itself is fine —
`#60a5fa` on `#141922` = 6.93:1 — so this is specifically the *control
boundary*, which 1.4.11 governs.

**Fix — dark-only, one line in the `.dark` block** (`src/index.css`, alongside
the other `.dark` overrides):

```css
.dark .btn-inverse { border: 1px solid var(--color-accent); }
```

Verified against both adjacent surfaces:

| border `#60a5fa` vs | ratio | Needs 3:1 |
|---|---|---|
| band `#1e40af` | **3.43:1** | ✅ |
| band `#172554` | **5.78:1** | ✅ |
| its own fill `#141922` | **6.93:1** | ✅ |

Do **not** add a single border colour for both themes: light `#1d4ed8` against
the light band `#2563eb` is **1.30:1** — that would break the currently-passing
light mode. Hence the `.dark`-scoped rule.

---

### 5. Medium — gallery image swaps are never announced

**SC 4.1.3 Status Messages**, Level AA.

- `src/components/Gallery.tsx:39` — `<img src={current} alt={alt} …>`: `alt` is
  the **same string for every frame** (`src/pages/PropertyDetail.tsx:65` passes
  `property.title`), so the accessibility tree's text content does not change
  when the image changes.
- `grep -n "role=\|aria-live" src/components/Gallery.tsx` → **no matches.**
  No live region anywhere in the component.

The selected thumbnail *is* programmatic — `src/components/Gallery.tsx:69`
`aria-current={i === index}` ✅ — so this is **not** a 4.1.2 failure on the
controls. The gap is purely the announcement of the changed content.

**Status: requires assistive technology.** Whether the impact is real depends on
whether the user's screen reader announces an `aria-current` change on the
focused control; several do not.

**Fix — reuses an existing i18n key:**

```tsx
{/* src/components/Gallery.tsx, after line 39 */}
<p role="status" className="sr-only">
  {t('a11y.imageOf', { i: index + 1, n: images.length })}
</p>
```

`a11y.imageOf` already exists (`Gallery.tsx:70`). Do **not** put `aria-live` on
the `<figure>` — that would re-announce the whole figure on every change.

---

### 6. Medium — the English word `English` is rendered without `lang="en"`

**SC 3.1.2 Language of Parts**, Level AA.

`src/components/Header.tsx:74-78`:

```tsx
{lang === 'ar' ? (
  t('lang.nameEnglish')                       // ← bare text node, no lang
) : (
  <span lang="ar">{t('lang.nameArabic')}</span> // ← correctly wrapped
)}
```

`src/lib/i18n.tsx:21` and `:203` define `'lang.nameEnglish': 'English'`.

The Arabic branch is wrapped; the English branch is not — the asymmetry is the
bug. On an Arabic page the language switcher announces "English" with Arabic
phonetics.

Page-level language is handled correctly: `src/lib/i18n.tsx:390`
`document.documentElement.lang = lang` → **SC 3.1.1 passes.** This is 3.1.2 only.

**Fix — one line:**

```tsx
{/* src/components/Header.tsx:75 */}
<span lang="en">{t('lang.nameEnglish')}</span>
```

---

### 7. Low — property-card focus outline is clipped by the card's `overflow-hidden`

**SC 2.4.7 Focus Visible**, Level AA. **Status: requires interaction — not
proven as a failure.**

- `src/components/PropertyCard.tsx:15` — `<article className="card card-hover group overflow-hidden">`
- `src/components/PropertyCard.tsx:16` — `<Link … className="block">` fills the
  card's content box (`.card` has no padding, `src/index.css:322-324`).
- Global focus style `src/index.css:177-181` draws `outline: 2px` at
  `outline-offset: 2px` → the whole outline band falls outside the link's box,
  i.e. outside the card's padding box, where `overflow: hidden` clips it.

Remaining signal: `src/index.css:332-336` `.card-hover:focus-within` →
`-translate-y-1` (4 px lift) + heavier shadow. **Identical to `:hover`**, so a
sighted keyboard user gets a lift but not the ring they get everywhere else
in the app.

**I cannot confirm the clipping or judge whether a 4 px lift is a sufficient
indicator without rendering it.** The lift probably *is* a visible indicator, so
2.4.7 is likely technically met — this is a robustness/consistency finding, not
a proven conformance failure.

**Fix — shared-component, one line** at `src/components/PropertyCard.tsx:16`:

```tsx
<Link to={…} className="block focus-visible:outline-offset:-3px">
```

Negative offset draws the ring *inside* the link box, clear of the clip.

---

### 8. Low — `<main>` suppresses its focus indicator after every route change

**SC 2.4.7 Focus Visible**, Level AA. **Status: requires interaction.**

- `src/App.tsx:120` — `<main id="main" tabIndex={-1} className="flex-1 outline-none">`
- `src/App.tsx:106-107` — `RouteFocus` runs `window.scrollTo(0, 0); document.getElementById('main')?.focus();`
  on every pathname change.
- `src/App.tsx:85` — the skip link targets the same element.

`outline-none` overrides `src/index.css:177`. Programmatic focus on a
`tabIndex={-1}` region *can* match `:focus-visible` when the preceding input was
a keyboard key — so for keyboard users this is a real suppression: after
activating the skip link or any nav link, there is no visible confirmation of
where focus now sits.

**Caveat:** suppressing focus rings on region targets is common, deliberate
practice, and WCAG 2.4.7's intent is aimed at controls. I am flagging it rather
than calling it a failure.

**Fix (needs a product decision, not prescribed):** drop `outline-none` from
`src/App.tsx:120`, or scope it so only pointer-initiated focus is quiet:
`focus-visible:outline-2 focus-visible:outline-focus`.

---

### 9. Low — opacity-modifier utilities ship hardcoded light-mode fallbacks

**SC 1.4.11 / 1.4.3** would fail in engines without `color-mix()`. **Not a
failure in any current browser.** Statically verified from the built CSS.

Tailwind v4 emits, for `bg-canvas/80` (used at `src/components/Header.tsx:37`):

```
.bg-canvas\/80{background-color:#f6f5f1cc}
@supports (color:color-mix(in lab, red, red)){
  .bg-canvas\/80{background-color:color-mix(in oklab, var(--color-canvas) 80%, transparent)}
}
```

(from `dist/assets/index-CGSUCYWy.css`; order is correct — the token-driven
version wins where supported).

Affected: `src/components/Header.tsx:37` (`bg-canvas/80`),
`src/components/Header.tsx:112` (`bg-canvas/95` → `#f6f5f1f2`),
`src/index.css:373` (`.nav-link-active` → `#1d4ed81a`),
`src/index.css:378` (`.input` focus ring → `#2563eb40`),
`src/index.css:366` (`.icon-btn` hover), `src/components/Pagination.tsx:49`.

In Chrome <111 / Safari <16.2 / Firefox <113, dark mode would render a **light
sticky header** (`#f6f5f1cc`) and a light active-nav tint over dark content.
Every `var(--color-*)` declaration is unaffected — only the fallbacks are wrong.

**Recommendation: accept it** (market share <5 %) and record the decision, so it
isn't later mistaken for an oversight. If those engines matter, replace the few
`/80`-style utilities with hand-written CSS in `src/index.css`.

---

### Observations (not findings)

- **`line-strong` has effectively zero margin on the hero.** `#8b857a` vs the
  hero's `brand-100` stop `#dbeafe` = **3.0019:1** — passes SC 1.4.11 by
  0.002:1. Any darkening of `brand-100` or lightening of `line-strong` flips it
  to a failure. Worth a comment in `src/index.css` next to `--color-line-strong`.
- **`ErrorFallback` never sets the page title.** `src/App.tsx:25-41` has no
  `usePageTitle`, while all six routes do (`grep -rn usePageTitle src/pages/` →
  6 files, plus `src/App.tsx:66` for 404). Crash-only screen; `SC 2.4.2` is
  still satisfied by the stale title, so this is hygiene, not a defect.

---

## Theme toggle — specific review

**Markup** (`src/components/Header.tsx:84-91`):

```tsx
<button
  type="button"
  aria-label={t('theme.label')}
  aria-pressed={theme === 'dark'}
  …
>
  {theme === 'dark' ? <Sun aria-hidden="true" /> : <Moon aria-hidden="true" />}
</button>
```

| Check | Result |
|---|---|
| Native `<button>` | ✅ — no `role="button"` needed or present |
| Accessible name | ✅ `theme.label` — `src/lib/i18n.tsx` (ar) / (en), bilingual |
| State exposed | ✅ `aria-pressed` — correct pattern for a two-state toggle |
| Icon decorative | ✅ `aria-hidden="true"` on both lucide icons (`Header.tsx:89,91`) |
| Focus visibility | ✅ inherits global `:focus-visible` (`src/index.css:177-181`) |
| Target size | ✅ `.icon-btn` = `p-2.5` (10 px) + 24 px icon = **44 × 44** (`src/index.css:364-367`) |
| State conveyed without colour | ✅ icon *shape* changes (Sun ↔ Moon), plus a full-page surface change, plus `aria-pressed` |
| Preference respected | ✅ `src/lib/theme.ts:27-28` reads `prefers-color-scheme: dark` as the default; `:19` reads stored value |
| `color-scheme` | ✅ `src/index.css:113` dark / `:158` light → native scrollbars and form controls follow |
| Theme-colour meta | ✅ `src/lib/theme.ts:49` updates `<meta name="theme-color">` |
| Reduced motion | ✅ theme cross-fade is gated behind `prefers-reduced-motion: no-preference` (`src/index.css:203-214`); `:216-225` collapses durations |

**Not verified:** what a screen reader actually *announces* on toggle (label +
`aria-pressed` state). Requires NVDA / VoiceOver / TalkBack. Also not verified:
that the toggle does not steal focus, and that the icon swap does not cause a
layout jump.

**Language toggle, same component — a defect.** See finding #6: `Header.tsx:74-76`
renders `English` with no `lang="en"`.

---

## Regression sweep — 2026-10-05 findings, re-checked against current code

| # | Prior severity | Status | Evidence |
|---|---|---|---|
| 1 | High | **Fixed** | Focus effect `LeadForm.tsx:47-53`; `aria-invalid` `:74`; `aria-describedby` `:75`; `role="alert"` `:99` |
| 2 | High | **Partially fixed** | `aria-invalid`/`aria-describedby` now at `Footer.tsx:80-81`, success has `role="status"` `:89` — **error `<p>` at `:94` still has no role → carried forward as finding #2** |
| 3 | High | **Fixed** | `text-stone-400` gone; `placeholder:text-ink-faint` `src/index.css:380`; `.field-error` `danger-text` `:387`. `#6b6560` on `#ffffff` = **5.74:1**, dark `#979eab` on `#141922` = **6.54:1** |
| 4 | High | **Fixed** | `usePageTitle` on all 6 routes: `Home.tsx:10`, `Listings.tsx:22`, `PropertyDetail.tsx:14`, `Contact.tsx:8`, `Entrust.tsx:9`, `PropertyRequest.tsx:9`, plus 404 at `App.tsx:66` |
| 5 | Medium | **Fixed** | `autocomplete="email"` `Footer.tsx:76` |
| 6 | Medium | **Fixed** | `SuccessBanner` focuses itself: `LeadForm.tsx:111` + `tabIndex={-1}` `:118` + `role="status"` `:117` |
| 7 | Medium | **Fixed** | Skip link `App.tsx:80-91`, `sr-only focus:not-sr-only`, targets `#main` |
| 8 | Medium | **Fixed** | `.input` uses `border-line-strong` `src/index.css:379` → `#8b857a` = **3.66:1** on white, **3.10:1** worst case; dark `#6b7488` = **3.76–4.12:1** |
| 9 | Medium | **Fixed** | `PropertyDetail.tsx:61` sr-only `h1`; `Listings.tsx:65` `h1` → `:101` `h2` → `PropertyCard.tsx:38` `h3` |
| 10 | Medium | **Fixed** | Tabs pattern removed; plain `<button>`s with `aria-current` (`Gallery.tsx:66-74`); **silent image change carried forward as finding #5** |
| 11 | Medium | **Fixed** | `RouteFocus` `App.tsx:106-107` focuses `#main` on every pathname change |
| 12 | Medium | **Fixed** | `Pagination.tsx:30` `flex flex-wrap` |
| 13 | Medium | **Fixed** | `scroll-padding-top: 5rem` `src/index.css:160` — 80 px vs a 64 px header |
| 14 | Low | **Fixed** | `Header.tsx:109-114`: nav always in DOM, `hidden` class when closed → `aria-controls` never dangles; `hidden` = `display:none` → links unreachable when closed |
| 15 | Low | **Fixed** | `unicode-bidi: isolate` on `.num` `src/index.css:189-195`; units deliberately kept **outside** the isolate, documented at `src/lib/format.ts:25-28` |
| 16 | Low | **Fixed** | `required` present on the inputs (`Contact.tsx:48,59,72,94,103`, `Entrust.tsx:63,74,87,109,138,180`, `PropertyRequest.tsx:68,79,92`, `Footer.tsx:75`); `noValidate` on the forms only disables the *browser* validation UI, the `required` semantics still reach AT |
| 17 | Low | **Fixed** | `.input` no longer has `focus:outline-none`; `src/index.css:378` uses `focus:border-focus focus:ring-2 focus:ring-focus/25`. Built CSS confirms both the ring **and** the global `:focus-visible` outline apply |

**No prior finding has regressed.** Two carry forward (prior #2 → finding #2,
prior #10 → finding #5).

---

## Dark-mode classic breaks — targeted sweep

| Check | Status | Evidence |
|---|---|---|
| Raw hex / `dark:` utilities in components | ✅ none | `grep -rn "dark:" src --include=*.tsx` → 0; `grep -rn "#[0-9a-fA-F]\{6\}" src --include=*.tsx` → 0. Everything is token-driven |
| Sticky header becomes light | ✅ modern browsers | `bg-canvas/80` → `color-mix(… var(--color-canvas) …)` in `dist/assets/index-CGSUCYWy.css`. **Fails only in pre-`color-mix` engines → finding #9** |
| `color-scheme` set | ✅ | `src/index.css:113` dark, `:158` light → scrollbars, form controls, autofill base follow the theme |
| Logo visibility | ✅ | `public/logo.png` decoded: 10 % opaque, opaque-pixel luminance 0.214–0.550 → **4.61:1** vs dark header `#0b0e14` (needs 3:1) |
| Focus ring lost on dark surfaces | ✅ | `--color-focus` dark `#60a5fa`: 7.60:1 on canvas, 6.93:1 on surface, 4.11:1 worst case (over glow-a) — all ≥ 3 |
| `.btn-inverse` on the CTA band | ❌ | **2.02:1 / 1.20:1 → finding #4** |
| Hero glows in dark | ❌ (narrow viewports) | glow-b α0.16 over `.btn` → **4.02:1 → finding #1** |
| `.input` boundary | ✅ | `#6b7488` → 4.12:1 canvas, 3.76:1 surface, 3.32:1 surface-2 — all ≥ 3 |
| Placeholder / faint text | ✅ | `#979eab` → 7.17 / 6.54 / 5.78:1 — all ≥ 4.5 |
| Disabled `.btn` | ℹ️ exempt | `disabled:opacity-60` → `#9d9fa1` on `#1b4195` = 3.54:1 (light 2.94:1). **Inactive UI is exempt from 1.4.3 and 1.4.11** — reported for information only, no action |
| Card / header borders | ℹ️ | `line` `#272e3b` vs `#141922` ≈ 1.3:1. Decorative separators are not user-interface components; 1.4.11 does not apply. No action |

---

## Verified passes (record so nobody re-does them)

Static, cited — no browser needed:

- **Skip link** `App.tsx:80-91` — `sr-only focus:not-sr-only`, `z-50`,
  `bg-accent-solid` / `text-on-accent` = **6.70:1** (light) / **5.17:1** (dark).
- **Heading structure** — Home `h1` (`Home.tsx:23`) → `h2` (`:46,:95,:104`) →
  `h3` (`PropertyCard.tsx:38`); Listings `h1` (`:65`) → `h2` (`:101`) → `h3`;
  PropertyDetail sr-only `h1` (`:61`) → `h2` (`:68,:87,:129`); every form page
  has an `h1`. No skipped levels. No `h4` anywhere.
- **Focus styling** `index.css:177-186` — `2px solid var(--color-focus)` at
  `2px` offset on every `:focus-visible`; `.cta-band :focus-visible` swaps to
  `on-accent` so the ring survives the blue band.
- **`scroll-padding-top: 5rem`** `index.css:160` — 80 px vs a 64 px sticky header.
- **Reduced motion** `index.css:203-225` — colour transitions gated behind
  `prefers-reduced-motion: no-preference`; `reduce` collapses durations,
  animations and smooth scroll.
- **Language switching** `i18n.tsx:390-391` — `document.documentElement.lang`
  and `dir` both updated → SC 3.1.1.
- **Touch targets** — `.icon-btn` 44×44 (`index.css:364-367`), `.overlay-btn`
  44×44 (`index.css:478`), gallery thumbnails 96×64 (`Gallery.tsx:71`). All ≥
  SC 2.5.8's 24×24.
- **`aria-expanded` / `aria-controls`** `Header.tsx:98-99` with the target
  always in the DOM (`:109-114`), `display:none` when closed.
- **Live regions** — `Home.tsx:62` `role="alert"`, `Listings.tsx:73`
  `role="alert"`, `Listings.tsx:101` `aria-live="polite"` (result count),
  `LeadForm.tsx:99` `role="alert"`, `LeadForm.tsx:117` `role="status"`,
  `Footer.tsx:89` `role="status"`. (The footer *error* is the one hole → #2.)
- **`aria-hidden` on non-focusable decoration** — 35 usages, all on lucide SVGs;
  `grep -rn tabIndex src/` returns only `LeadForm.tsx:118` and `App.tsx:120`,
  both `tabIndex={-1}`. No focusable element carries `aria-hidden`.
- **No dialogs or modals exist** (`grep -rn "createPortal\|<dialog\|role=\"dialog\|aria-modal" src/` → none),
  so **focus-return-on-close was not applicable** to this build.
- **Bidi on numbers** `index.css:189-195` + `format.ts:25-28` — units isolated
  from the LTR run by design.
- **All 156 contrast pairs** other than the ones listed above pass — full output
  from `/tmp/opencode/a11y/contrast.mjs`.

---

## Not verified — what a real conformance pass still owes this codebase

Nothing below was performed. **No browser exists in this environment**; do not
read any "pass" above as covering these.

**Keyboard (WCAG 2.1.1, 2.1.2, 2.4.1, 2.4.3, 2.4.7)**

- [ ] Full tab walk of all seven routes with no mouse. I did not do this.
- [ ] Skip link: activate, confirm focus lands inside `main` and is *visible*.
- [ ] Focus order across the hero → featured grid → CTA band → footer.
- [ ] Mobile menu: open, tab through, close — does focus return to the toggle?
- [ ] Route change: confirm focus actually lands on `main` and not `body`
      (`App.tsx:106-107`) — mechanism is present, behaviour unconfirmed.
- [ ] Filter bar on `/properties`: every control reachable and operable.
- [ ] Pagination: reach every page button by keyboard.

**Contrast under real rendering**

- [ ] Measure the glow alpha at each hero element at 320 / 375 / 768 / 1280 px.
      Findings #1 and #3 are *geometry-derived worst cases*, not measurements.
- [ ] Confirm whether `overflow: hidden` on `.card` actually clips the link's
      focus outline (finding #7).
- [ ] Confirm whether `:focus-visible` matches on programmatic focus after the
      skip link (finding #8).
- [ ] Autofill rendering: no `:-webkit-autofill` rules exist; behaviour relies
      entirely on `color-scheme`. Untested in either theme.

**Reflow / zoom / responsive (SC 1.4.4, 1.4.10, 1.4.12)**

- [ ] 320 px width, no horizontal scroll.
- [ ] 200 % zoom, no horizontal scroll.
- [ ] 400 % zoom (SC 1.4.10 reflow).
- [ ] The CTA band and hero buttons at each of those widths.

**Assistive technology**

- [ ] Screen reader pass (NVDA + Firefox, VoiceOver + Safari): headings, links,
      form labels, error announcement on submit, gallery `aria-current`,
      theme-toggle announcement, live regions on Listings.
- [ ] Confirm the theme toggle announces label + pressed state.
- [ ] Confirm `aria-expanded` / `aria-controls` announce on the mobile menu.

**Other**

- [ ] `prefers-contrast: more` and `forced-colors: active` — no custom handling
      exists anywhere in `src/index.css`.
- [ ] Re-running an automated scanner — **none was available for this audit**;
      install `@axe-core/cli` (or add `axe-core` to devDependencies) and run it
      against a built preview before signing off. A green scan will *not*
      catch findings #1, #2, #5, #7 or #8.

---

## What I did not flag, and why

- **`disabled:opacity-60` on `.btn`** → 2.94:1 light / 3.54:1 dark. Inactive UI
  is explicitly exempt from SC 1.4.3 and 1.4.11. Not a finding.
- **Card and header borders (`line`)** → ~1.2–1.3:1. Decorative separators are
  not user-interface components. Not a finding.
- **`.btn-secondary`'s white fill vs the hero background** → 1.05–1.22:1. The
  fill does not need 3:1; the *border* carries the boundary and measures
  3.0019:1. The fill-only number is not a violation on its own. (The border
  *does* fail once glow-b overlays it — that is finding #1.)
- **`role="button"` / redundant ARIA on native elements** — `grep` found none.
  Every control is a native `<button>` or `<a>`.
- **`aria-current` on thumbnails** (`Gallery.tsx:69`) — present and correct; I
  initially suspected it was missing and checked.
- **`aria-current="page"` on nav** — react-router's `NavLink`
  (`Header.tsx:52-61`) supplies it automatically; not a gap.
