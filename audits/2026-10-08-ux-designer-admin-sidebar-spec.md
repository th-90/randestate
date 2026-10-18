# Design Spec: Admin panel chrome — sidebar, EN/AR toggle, RTL/LTR (Filament v5)

**Agent:** ux-designer · **Date:** 2026-10-08 · **Scope:** `randestate/backend` admin panel (`/admin`, Filament v5) — sidebar, language toggle, direction handling, accessibility, brand cohesion
**State:** spec complete — **no PHP, CSS, or Blade file was edited** (read-only investigation)
**Method:** every colour pair below is a *computation*, not an impression: WCAG contrast ratios computed by Filament's own implementation (`Color::calculateContrastRatio`, threshold `Color::WCAG_AA_TEXT = 4.5`) via `php artisan tinker`, run against the real registered palettes. No browser and no AT was available, so nothing here is a rendered-page or screen-reader measurement — see §Risks.

---

## Summary — findings, worst first

| # | Severity | Finding | Location | Measured |
|---|----------|---------|----------|----------|
| 1 | **Critical** | Dark-mode primary CTA fails WCAG AA: white text on `#4b79e3` | palette registered at `backend/app/Providers/Filament/AdminPanelProvider.php:34` | **4.05:1** (needs 4.5) |
| 2 | **Critical** | Sidebar nav items have **no focus indicator** — `outline-hidden`, focus only changes bg, no ring | `vendor/filament/filament/resources/css/components/sidebar.css:200` (`:200`–`:201`), focus rule `:195` | selector audit: zero `focus-visible:ring` in `sidebar.css` |
| 3 | **High** | Desktop sidebar is **invisible**: `lg:bg-transparent` over an identical body surface, no border | `sidebar.css:62`, `layout.css:5` | **1.00:1** (req 1 unmet) |
| 4 | **High** | Default active nav state is invisible on a light sidebar and colour-only | `sidebar.css:170` (`bg-gray-100`) | **1.10:1** fill vs white |
| 5 | **High** | Default nav icons fail non-text contrast on a light sidebar | `sidebar.css:211` (`text-gray-400`) | **2.58:1** (needs 3.0) |
| 6 | **Medium** | Brand hex never reaches runtime: `Color::hex('#1d4ed8')` desaturates; light primary CTA renders pale periwinkle with navy text | `AdminPanelProvider.php:34`–`:36` | runtime `primary-600 = #4b79e3`, CTA `#7facff`/`#16264b` = 7.03 (passes, but off-brand) |
| 7 | **Medium** | **No language switch exists anywhere in the admin**; panel locale is pinned to `en` | `base.blade.php:15`–`:16`, `backend/config/app.php:81`, `SetApiLocaleFromAcceptLanguage.php:30` (API-only) | — |
| 8 | **Medium** | App-authored English hardcoded in nav groups, widgets, welcome band (Filament ships `ar`, these do not) | `AdminPanelProvider.php:38`–`:41`, `welcome-band.blade.php:3,5,8`, `DashboardStats.php:33`–`:59`, `RecentListingsWidget.php:31`–`:58` | grep-verified, see §6 |
| 9 | **Medium** | Welcome band uses `text-transform:uppercase; letter-spacing:0.08em` — breaks Arabic letter joining | `welcome-band.blade.php:3` | — |
| 10 | **Low** | Logo at Filament default `1.5rem` → visible ink only ≈ 21 px wide × 10 px tall; ink `#0d91d7` on white = 3.43:1 (passes 3:1, but too small to read) | `vendor/filament/filament/resources/views/components/logo.blade.php:7`, PIL bbox on `public/logo.png` | ink bbox `(23,73)-(249,183)`, 90 % transparent |
| 11 | **Low** | Topbar/content seam invisible: white topbar over body `gray-50` | `topbar.css:9`–`:10`, `layout.css:5` | **1.04:1**, no rule |
| 12 | **Low** | Theme switcher is buried inside the user-menu dropdown; language switcher must not repeat that mistake | `vendor/filament/filament/resources/views/components/user-menu.blade.php:122`–`:126` | — |

---

## Design decisions at a glance

| Requirement | Decision |
|---|---|
| 1. Sidebar distinguishable | Light sidebar = brand **surface white `#ffffff`**, content = brand **canvas `#f6f5f1`**, separated by a **1px `#8b857a` hairline** (3.61 / 3.32 vs both sides). Dark sidebar = `#1d2431` vs canvas `#0b0e14` + 1px `#6b7488` (3.57 / 4.37). |
| 2. EN/AR toggle | Two-segment control `EN` / `ع`, always visible in the **topbar**, rendered via `PanelsRenderHook::GLOBAL_SEARCH_AFTER`. Active segment = brand fill + `aria-current`. |
| 3. WCAG AA + focus | Every text pair ≥ 4.5:1, every UI/boundary pair ≥ 3:1 (tables below). New `focus-visible` outline for nav items + toggle: 2px `#2563eb` (light) / `#60a5fa` (dark). |
| 4. Cohesion with public site | Admin tokens derived from `frontend/src/index.css` (`canvas/surface/ink/line/accent`). Register an **explicit primary shade map** so runtime primary = site accent (`#1d4ed8` light / `#2563eb` dark), fixing finding 1 and 6 in one change. |
| 5. Requirement 1 strings | Copy deck in §6 (EN + AR), to be moved into `lang/en/*`, `lang/ar/*` by frontend-engineer + backend-engineer (handoff). |
| 6. Direction handling | Logical properties only; Filament already flips layout via `dir` + `rtl:` variants; `uppercase`/tracking scoped to `html[dir="ltr"]`; numbers `unicode-bidi: isolate`. |
| 7. Dark-mode support | All tokens dual-valued, bound to Filament's `.dark` class on `<html>` (already `@custom-variant dark`-style in `frontend/src/index.css:8`); our overrides use `.dark …`. |

---

## 1. Tokens

All values are design tokens; no component below may carry a raw hex. Names are the proposed CSS custom properties for the admin chrome. Brand sources: `frontend/src/index.css:24`–`:62` (light) and `:112`–`:131` (dark).

### 1.1 Token table

| Token | Light | Dark | Brand source | Purpose |
|---|---|---|---|---|
| `--admin-canvas` | `#f6f5f1` | `#0b0e14` | `--color-canvas` | content area background (`.fi-body`) |
| `--admin-sidebar` | `#ffffff` | `#1d2431` | `--color-surface` / dark `--color-surface-2` | sidebar background |
| `--admin-line` | `#8b857a` | `#6b7488` | `--color-line-strong` (light) / slate (dark, chosen for ≥3:1) | sidebar↔content boundary, topbar seam, toggle border |
| `--admin-label` | `#1c1917` | `#f2f4f8` | `--color-ink` | nav item labels |
| `--admin-muted` | `#57534e` | `#b8bfcb` | `--color-ink-muted` | nav icons, group labels (light) |
| `--admin-group` | `#57534e` | `#979eab` | `--color-ink-muted` / `--color-ink-faint` | section group labels |
| `--admin-hover-bg` | `rgba(29,78,216,.08)` | `rgba(96,165,250,.14)` | brand blue tint | nav item / segment hover |
| `--admin-active-bg` | `#1d4ed8` | `#2563eb` | `--color-accent-solid` light/dark | active nav pill, active toggle segment |
| `--admin-active-fg` | `#ffffff` | `#ffffff` | `--color-on-accent` | text on active pill/segment |
| `--admin-focus` | `#2563eb` | `#60a5fa` | `--color-focus` / dark `--color-accent` | focus-visible outline |
| `--admin-track` | `#f6f5f1` | `#0b0e14` | canvas | language-toggle track |
| `--admin-topbar` | `#ffffff` | `#18181b` | Filament default (`topbar.css:10`) — unchanged | topbar background (documented, not overridden) |

### 1.2 Contrast table (computed, WCAG 2.x, via Filament `calculateContrastRatio`)

**Text — needs ≥ 4.5:1**

| Pair | Light | Dark |
|---|---|---|
| nav item label `--admin-label` on sidebar | `#1c1917`/`#ffffff` = **18.64** ✓ | `#f2f4f8`/`#1d2431` = **15.10** ✓ |
| group label `--admin-group` on sidebar | `#57534e`/`#ffffff` = **7.73** ✓ | `#979eab`/`#1d2431` = **6.26** ✓ |
| active pill label | `#ffffff`/`#1d4ed8` = **6.79** ✓ | `#ffffff`/`#2563eb` = **5.18** ✓ |
| hover tint (computed composite) with label | `#1c1917`/`#edf1fc` = **16.56** ✓ | `#f2f4f8`/`#26364d` = **11.68** ✓ |
| toggle inactive segment on track | `#57534e`/`#f6f5f1` = **7.11** ✓ | `#979eab`/`#0b0e14` = **7.67** ✓ |
| toggle active segment | `#ffffff`/`#1d4ed8` = **6.79** ✓ | `#ffffff`/`#2563eb` = **5.18** ✓ |
| primary CTA (with recommended palette, §5) | `#eff6ff`/`#1d4ed8` = **6.25** ✓ | `#eff6ff`/`#1d4ed8` = **6.25** ✓ |
| primary CTA hover (recommended) | `#eff6ff`/`#2563eb` = **4.78** ✓ | `#eff6ff`/`#2563eb` = **4.78** ✓ |
| *as shipped today* primary CTA | `#16264b`/`#7facff` = 7.03 ✓ | `#ffffff`/`#4b79e3` = **4.05 ✗** |

**UI / boundaries / focus — needs ≥ 3:1**

| Pair | Light | Dark |
|---|---|---|
| sidebar boundary `--admin-line` vs sidebar | `#8b857a`/`#ffffff` = **3.61** ✓ | `#6b7488`/`#1d2431` = **3.57** ✓ |
| sidebar boundary `--admin-line` vs canvas | `#8b857a`/`#f6f5f1` = **3.32** ✓ | `#6b7488`/`#0b0e14` = **4.37** ✓ |
| nav icon `--admin-muted` on sidebar | `#57534e`/`#ffffff` = **7.73** ✓ | `#b8bfcb`/`#1d2431` = **9.10** ✓ |
| *as shipped* icon `gray-400` on sidebar | `#9f9fa9`/`#ffffff` = **2.58 ✗** | `#71717b`/`#1d2431` = 3.46 ✓ |
| active pill fill vs sidebar (state indicator) | `#1d4ed8`/`#ffffff` = **6.79** ✓ | `#2563eb`/`#1d2431` = **3.20** ✓ |
| *as shipped* active fill `gray-100` vs sidebar | `#f4f4f5`/`#ffffff` = **1.10 ✗** | `#282f3b`/`#1d2431` = **1.17 ✗** |
| toggle track border vs white topbar / track | **3.61** / **3.32** ✓ | **4.06** / **4.37** ✓ |
| focus outline vs topbar / track | `#2563eb`: **5.18** / **4.76** ✓ | `#60a5fa`: **7.52** / **8.09** ✓ |
| logo ink `#0d91d7` vs topbar (non-text) | `#ffffff` = **3.43** ✓ | `#18181b` = **5.51** ✓ |

**Structural fills (informational — not WCAG-governed, listed so nobody "fixes" them into borders)**

| Pair | Light | Dark |
|---|---|---|
| sidebar vs canvas | `#ffffff`/`#f6f5f1` = 1.09 | `#1d2431`/`#0b0e14` = 1.23 |
| topbar vs canvas | 1.09 | 1.08 |
| *as shipped* sidebar vs content at desktop | **1.00** (`#fafafa`/`#fafafa`) | — |

> The boundary rule does the separating work (≥ 3.3:1 on both sides); the fill difference is a secondary cue. That is deliberate: a heavier fill delta (e.g. greige `#e7e5db`) was tested and rejected because it pushes the default group label to **3.82:1 ✗** and icons to **2.05:1 ✗**, and washes the logo to **2.75:1 ✗**.

---

## 2. Sidebar — component spec

### 2.1 Anatomy

```
.fi-sidebar (fixed, w: var(--sidebar-width) = 20rem  HasSidebar.php:11)
├── .fi-sidebar-header        ← mobile drawer only (lg:hidden, sidebar.css:138-140)
│   └── logo + brand name
└── .fi-sidebar-nav           (px-6 py-8, gap-y-7   sidebar.css:154-157)
    └── .fi-sidebar-group
        ├── .fi-sidebar-group-label      (text-sm font-medium  sidebar.css:31-33)
        └── .fi-sidebar-item
            └── .fi-sidebar-item-btn     (rounded-lg p-2, gap-x-3  sidebar.css:200-201)
                ├── .fi-icon
                ├── .fi-sidebar-item-label (truncate  sidebar.css:224-227)
                └── optional badge
```

- Width: `20rem` (`HasSidebar.php:11`), not collapsible on desktop (`HasSidebar.php:15` → `false`), topbar on (`HasTopbar.php:11` → `true`) — so **the desktop sidebar carries no header/logo**; the logo lives in `.fi-topbar-start`, which is `hidden … lg:flex` (`topbar.css:33`–`:35`).
- Desktop position: below the topbar — `.fi-body-has-topbar .fi-sidebar { lg:top: var(--topbar-height) }` (`sidebar.css:74`–`:76`).
- Mobile: off-canvas drawer, `-translate-x-full` when closed (`sidebar.css:70`–`:72`), opened by `.fi-sidebar-open-sidebar-btn` (`sidebar.css:282`).

### 2.2 Background & boundary (requirement 1)

```css
/* our override — unlayered, wins over sidebar.css:62 without !important */
.fi-sidebar { background: var(--admin-sidebar); border-inline-end: 1px solid var(--admin-line); }
.dark .fi-sidebar { /* token flips inside .dark */ }
.fi-body { background: var(--admin-canvas); }          /* replaces gray-50, layout.css:5 */
.fi-body-has-topbar .fi-sidebar-header { background: var(--admin-sidebar); } /* mobile drawer header — currently white/gray-900, sidebar.css:138-140 */
```

Mobile keeps the drawer header at the **same fill as the nav** (no white/greige seam), with the logo on `#ffffff` = **3.43:1** ✓.

### 2.3 States

| State | Light | Dark | Tokens |
|---|---|---|---|
| **Default** | label `#1c1917`, icon `#57534e` | label `#f2f4f8`, icon `#b8bfcb` | `--admin-label`, `--admin-muted` |
| **Hover** | `--admin-hover-bg` (8 % blue tint, composite `#edf1fc`) | 14 % `#60a5fa` tint (composite `#26364d`) | label unchanged (16.56 / 11.68 ✓) |
| **Focus-visible** | same as hover **plus** `outline: 2px solid var(--admin-focus); outline-offset: 2px` | outline `#60a5fa` | **new — Filament ships none** (finding 2) |
| **Active / current** | fill `#1d4ed8`, label+icon `#ffffff` | fill `#2563eb`, label+icon `#ffffff` | + `aria-current="page"` |
| **Pressed** | same as active (instant, no transform) | same | — |
| **Disabled** | not rendered — Filament hides disabled nav items; do not add a disabled style | | |
| **Loading** | pill stays during Livewire navigation (`fi-transition-*`, `sidebar.css:227`–`:240`); keep `transition: background-color 150ms` under reduced-motion guard | | |
| **Error / Empty** | N/A for navigation | | |

**Why override the default active state** (finding 4): Filament's active style is `bg-gray-100` + `text-primary-700` (`sidebar.css:170`, `:186`) — on the light sidebar that is a **1.10:1** fill change distinguished by hue alone. The solid pill encodes state by luminance inversion (dark label ↔ white-on-blue), so it survives greyscale and colour-vision deficiency, and `aria-current` carries it to AT.

### 2.4 Responsive

| Width | Behaviour |
|---|---|
| `< 640px` | off-canvas drawer + overlay (`.fi-sidebar-close-overlay`, `sidebar.css:79`); header shows logo at `1.5rem` → spec **`brandLogoHeight: 3rem`** (finding 10: ink ≈ 42 px wide × 21 px tall); toggle stays in the topbar (§3.4) |
| `640–1023px` | same drawer — Filament's sidebar is a `lg:` (≥1024) feature; do not invent a tablet breakpoint |
| `≥ 1024px` | fixed 20rem sidebar under the topbar, sticky, non-collapsible |

### 2.5 Accessibility checklist (sidebar)

- [x] Focus visible — 2px `var(--admin-focus)`, offset 2px (new rule; currently absent)
- [x] Contrast ≥ 4.5:1 text, ≥ 3:1 UI — §1.2, all ✓
- [x] Active state not colour-alone — fill + luminance flip + `aria-current`
- [x] Motion respects `prefers-reduced-motion` — transitions inside `@media (prefers-reduced-motion: no-preference)`
- [x] Touch targets ≥ 44 × 44 CSS px — item button is `p-2` (8px) + `text-sm/leading-6` label (24px) ≈ 40px tall *visible*; add `::after { inset-block: -4px }` → 48px on touch (`@media (pointer: coarse)`)
- [x] `dir`-correct geometry — logical properties only (§4)
- [ ] Rendered/AT verification — **not done, no browser/AT available**

---

## 3. Language toggle — component spec

### 3.1 Placement (decision + rejected alternatives)

**Use `PanelsRenderHook::GLOBAL_SEARCH_AFTER`** — `vendor/filament/filament/resources/views/livewire/topbar.blade.php:273` (constant `vendor/filament/filament/src/View/PanelsRenderHook.php:37`). It renders inside `.fi-topbar-end` (`topbar.blade.php:265`, `topbar.css:58`–`:60` — `ms-auto`, `gap-x-4`), before the user menu — i.e. **always visible, both directions, all widths.**

| Alternative | Why rejected |
|---|---|
| `SIDEBAR_LOGO_AFTER` (`PanelsRenderHook.php:127`) | lands in the drawer header which is `lg:hidden` (`sidebar.css:138`–`:140`) — invisible on desktop |
| `TOPBAR_END` (`topbar.blade.php:288`) | renders *after* the avatar; language reads as a profile action |
| Sidebar footer | wrong affordance: language is global chrome, not navigation; also absent on mobile |
| Mirroring the site's header pattern of hiding it in the menu | site keeps it outside the collapsible menu too (`frontend/src/components/Header.tsx:103`) |
| **Theme toggle in the topbar** | Filament puts the theme switcher in the user-menu dropdown (`user-menu.blade.php:122`–`:126`); language must **not** go there (finding 12) — but adding a *second* topbar control is a separate, owner-approved decision, out of scope here |

### 3.2 Anatomy

```html
<div class="admin-locale" role="group" aria-label="{switch language string}">   <!-- sr/localized -->
  <a class="admin-locale-seg" href="/admin/locale/en" hreflang="en" aria-current="true|false">
    <span lang="en">EN</span>
    <span class="fi-sr-only">— Switch language to English</span>               <!-- localized -->
  </a>
  <a class="admin-locale-seg" href="/admin/locale/ar" hreflang="ar" aria-current="false|true">
    <span lang="ar">ع</span>
    <span class="fi-sr-only">— Switch language to Arabic</span>
  </a>
</div>
```

- Visible labels **`EN` / `ع`** — deliberately the *compact* forms (segment budget, §3.4), unlike the site's target-language word buttons (`Header.tsx:107`–`:109` uses `English`/`عربي`). Accessible names reuse the site's exact wording: `lang.switchToEn` / `lang.switchToAr` values `Switch language to English` / `تبديل اللغة إلى العربية` (`frontend/src/lib/i18n.tsx:207`–`:208`, `:24`–`:25`) — one voice across web and admin.
- `.fi-sr-only` is Filament's built-in utility (present in compiled `app.css`) — no new utility needed.
- `aria-current="true"` on the active segment (link model) — **if backend prefers POST buttons instead, use `aria-pressed` and drop `href`/`hreflang`; pick one with backend-engineer (handoff).**

### 3.3 States

| State | Light | Dark |
|---|---|---|
| **Default** | track `#f6f5f1`, 1px `#8b857a`, inactive label `#57534e` (7.11 ✓) | track `#0b0e14`, 1px `#6b7488`, inactive `#979eab` (7.67 ✓) |
| **Hover** (inactive seg) | `--admin-hover-bg` tint | same token, dark value |
| **Focus-visible** | `outline: 2px solid #2563eb; offset: 2px` (5.18 / 4.76 ✓) | `#60a5fa` (7.52 / 8.09 ✓) |
| **Active (current)** | fill `#1d4ed8`, label `#ffffff` (6.79 ✓) + `aria-current` | fill `#2563eb`, label `#ffffff` (5.18 ✓) |
| **Pressed** | `transform: scale(.98)` **only** inside `prefers-reduced-motion: no-preference` | same |
| **Disabled** | never — both locales always reachable | |
| **Loading** | n/a — navigation triggers a full round-trip (Livewire/Page visit); browser handles it | |
| **Error / Empty** | n/a | |

Geometry: track `height: 30px`, radius `8px`, 1px border; segments `min-width: 44px`, radius `6px`, `font: 600 13px/1`; hit area extended with `::after { position:absolute; inset-block: -7px; inset-inline: 0 }` → **44 × 44 CSS px** without overlapping the neighbour.

Motion: `transition: background-color 150ms ease, color 150ms ease` **wrapped in** `@media (prefers-reduced-motion: no-preference)`.

### 3.4 Width budget (arithmetic — must be smoke-tested at 320px, no browser available)

At 320px, topbar-end cluster = sidebar-toggle 36 + search 36 + toggle 90 (44+44+2 border) + avatar 36 + gaps 3×16 + container padding 2×16 = **278 ≤ 320** (42px slack). `.fi-topbar-start` (logo) is `lg:flex` only (`topbar.css:33`–`:35`) and the tenant menu is `hidden lg:block` (`topbar.css:12`–`:14`), so nothing else competes. **Risk: any future always-visible topbar-end item must re-run this budget.**

### 3.5 Accessibility checklist (toggle)

- [x] Not colour-alone — fill **+** `aria-current` **+** luminance-flipped label
- [x] Visible text ⊆ accessible name (WCAG 2.5.3) — `EN` ⊂ `EN — Switch language to English`
- [x] `lang`/`hreflang` on language-bearing elements (`Header.tsx:107`–`:109` precedent)
- [x] Focus visible — §3.3
- [x] Contrast — §1.2 (all ✓)
- [x] Touch target ≥ 44 × 44 — §3.3
- [x] Motion respects `prefers-reduced-motion`
- [ ] Screen-reader announcement order — **unverified, no AT available**
- [ ] 320px fit / 200 % zoom — **unverified, no browser available**

---

## 4. RTL / LTR rules (requirement 6)

`dir` and `lang` come from Filament itself: `base.blade.php:15`–`:16` → `lang="{{ app()->getLocale() }}"`, `dir="{{ __('filament-panels::layout.direction') }}"`. The translations exist: `vendor/filament/filament/resources/lang/en/layout.php:5` = `ltr`, `.../ar/layout.php:5` = `rtl`.

| Rule | Spec |
|---|---|
| **Geometry** | logical properties only: `inset-inline-start`, `border-inline-end`, `padding-inline`, `margin-inline`, `ms-auto`, `text-align: start`. Never `left/right` in our overrides. Filament already ships `rtl:` variants (`sidebar.css:68`–`:69`, `:109`–`:110`) and flips dropdown placement (`sidebar/group.blade.php:77`, `:89` — `document.dir`) |
| **Do NOT mirror** | logo, icons, gradients (`welcome-band.blade.php:1` gradient direction stays 135°), photos |
| **Uppercase / tracking** | only under `html[dir="ltr"]` — `welcome-band.blade.php:3` must become `.admin-welcome-eyebrow { text-transform: uppercase; letter-spacing: .08em } html[dir="rtl"] .admin-welcome-eyebrow { text-transform: none; letter-spacing: 0 }` (finding 9). Filament's own group labels are *not* uppercased (`sidebar.css:31`–`:33`) |
| **Numbers / codes** | `unicode-bidi: isolate` + `direction: ltr` for `JOD`, counts, dates — same rule as the site's `.num` block (`frontend/src/index.css`, the `direction: ltr` inside `.num` preserved by the site's i18n work) |
| **Fonts** | system stack only (no new webfonts — constraint). Arabic fallback must not inherit Latin-only metrics; nothing to do beyond avoiding `font-feature` assumptions from the site's `.display` rules on Arabic |
| **Toggle position** | sits in topbar-end (`ms-auto`) → it *moves* with direction, exactly like the avatar and search; that is correct (it is part of the reading flow's trailing edge), not a bug |
| **Sequencing** | `dir` flips **only after app locale is `ar`**. Today `config('app.php:81')` = `en` forever and the only locale middleware is API-scoped (`SetApiLocaleFromAcceptLanguage.php:28`–`:31` — "Inert outside the API"). **The toggle does nothing visible until backend ships session-based locale (handoff).** |

---

## 5. Brand cohesion — primary palette (requirements 3 + 4)

**Problem.** `->colors(['primary' => Color::hex('#1d4ed8')])` (`AdminPanelProvider.php:34`–`:36`) feeds Filament's `generatePalette`, which converts through HCT/oklch and returns a *different* colour family: runtime `primary-600 = #4b79e3`, `500 = #6394ff`, `400 = #7facff`, `700 = #3b61bc`. Two consequences: the brand hex never appears in the admin, and Filament's button colour map then resolves light CTA = pale `#7facff` + navy `#16264b`, dark CTA = `#4b79e3` + white = **4.05:1 ✗** (finding 1).

**Fix (one change, panel config only — no CSS override).** Register an explicit shade map:

| Shade | Hex | Role |
|---|---|---|
| 50 | `#eff6ff` | badge/tint text-on-tint |
| 100 | `#dbeafe` | tint surfaces |
| 200 | `#bfdbfe` | — |
| 300 | `#93c5fd` | — |
| 400 | `#60a5fa` | site dark `--color-accent` (`index.css:128`) |
| 500 | `#2563eb` | site `--color-brand-600` (`index.css:34`), CTA hover fill |
| **600** | **`#1d4ed8`** | **site `--color-accent-solid` light (`index.css:61`) — primary action fill** |
| 700 | `#1e40af` | site `--color-accent-hover` (`index.css:62`) |
| 800 | `#1e3a8a` | dark text-on-tint |
| 900 | `#172554` | — |
| 950 | `#0b1220` | — |

**Verified outcome** — run through Filament's own `ButtonComponentColorMap` (`vendor/filament/support/src/View/Components/ButtonComponent.php:43`–`:46`):

```
map: bg=600 text=50 hoverBg=500 hoverText=50 | darkBg=600 darkText=50 darkHoverBg=500 darkHoverText=50
LIGHT btn #1d4ed8 / #eff6ff = 6.25      DARK btn #1d4ed8 / #eff6ff = 6.25
LIGHT hov #2563eb / #eff6ff = 4.78      DARK hov #2563eb / #eff6ff = 4.78
```

Both modes: solid brand fill, AA text ✓, dark-mode failure gone, light-mode pale button gone. Also lifts `text-primary-700` active-label contrast on the sidebar to **7.12** and `primary-400` dark accents to **6.61** (measured earlier against the greige trial — recheck against final tokens at implementation).

**Accepted divergences (documented, not fixed):**
- Filament lightens on hover (`600 → 500`); the site darkens (`.btn:hover` → `#1e40af`, `index.css:352`). One shade-direction difference — flagged for the owner, not worth a CSS override.
- Site dark `--color-accent-solid` is `#2563eb` (`index.css:130`); Filament uses one palette for both modes, so admin dark CTA stays `#1d4ed8` (6.25 ✓ — *better* contrast than the site's 5.17). Documented so nobody "corrects" it.

---

## 6. Copy deck — strings that must move into translation files (requirement 5)

Filament's own chrome is fully translated (pack exists: `vendor/filament/filament/resources/lang/ar/{auth,layout.php,pages,widgets,…}`). These are **app-authored** and currently hardcoded:

### 6.1 Navigation groups — `AdminPanelProvider.php:38`–`:41`

| EN (shipped) | AR (proposed) | Notes |
|---|---|---|
| Listings | العقارات | site vocab: `nav.properties` = الأراضي is the *public* land-nav term; admin covers all listings → العقارات |
| Locations | المحافظات | matches `RecentListingsWidget` column `Governorate` |
| Leads | العملاء المحتملون | **confirm with product** — data source is `Contact` records (`DashboardStats.php:43`) |
| Settings | الإعدادات | — |

### 6.2 Welcome band — `resources/views/filament/widgets/welcome-band.blade.php`

| Line | EN (shipped) | AR (proposed) |
|---|---|---|
| `:3` | Rand Estate Admin | لوحة تحكم رند |
| `:5` | Welcome back, `{name}` | مرحباً بعودتك، `{name}` |
| `:8` | Manage listings, leads and settings from one place. | أدِر العقارات والعملاء والإعدادات من مكان واحد. |

Plus the finding-9 fix (§4). Gradient hexes on `:1` are already on-brand (`#1d4ed8 → #1e40af`).

### 6.3 Stats — `app/Filament/Widgets/DashboardStats.php:33`–`:59`

| Label (EN) | Label (AR) | Description (EN) | Description (AR) |
|---|---|---|---|
| Listings | العقارات | `{n} published` | `{n} منشور` |
| Featured | المميزة | shown on the homepage | تظهر في الصفحة الرئيسية |
| Contacts | جهات الاتصال | enquiries from the site | استفسارات من الموقع |
| Property requests | طلبات العقارات | wanted ads from visitors | طلبات بحث من الزوار |
| Entrustments | التوكيلات | management offers | عروض التوكيل |
| Subscribers | المشتركون | newsletter list | قائمة النشرة البريدية |

### 6.4 Recent listings columns — `app/Filament/Widgets/RecentListingsWidget.php:31`–`:58`

`Photo` صورة · `Title` العنوان · `Type` النوع · `Governorate` المحافظة · `Price` السعر · `Status` الحالة · `Views` المشاهدات

### 6.5 Toggle strings (reuse site keys)

Group label + segment suffixes = `lang.switchToEn` / `lang.switchToAr` values (§3.2). App must add these to its own `lang/{en,ar}` — `lang/` currently has only `ar.json` (4 lines) and `ar/{api,validation}` + `en/{api,validation}`; **`lang/en.json` does not exist**.

---

## 7. Delivery mechanism

- **One inline `<style>` view** registered from `AdminPanelProvider` via `->renderHook(PanelsRenderHook::STYLES_AFTER, …)` (`PanelsRenderHook.php:145`), rendered last in `<head>` (`base.blade.php:97`) — after `@filamentStyles` (`:70`), the theme CSS (`:72`), and Filament's `:root` variable block (`vendor/filament/support/resources/views/assets.blade.php:21`–`:27`).
- **No `!important` needed:** Filament's component CSS is layer-wrapped — verified `.fi-sidebar{` (byte 587162) sits inside `@layer components` (spans 7666 → 622545) in `public/css/filament/filament/app.css`, and unlayered styles beat layered styles of any specificity (CSS Cascade 5, "unlayered normal declarations"). Our hook output is unlayered.
- No new npm/composer dependency, no webfont, no build-step change — the panel's build pipeline is untouched.
- Tokens declared once on `:root` / `.dark` inside that same view; §1.2 is the acceptance table.

---

## 8. Risks / open questions

| # | Risk | Mitigation / owner |
|---|---|---|
| 1 | **Nothing rendered** — no browser or AT was available; all contrast is computed, budgets are arithmetic | frontend-engineer smoke test: 320px fit, 200 % zoom, drawer open/close, focus ring, both locales; qa-tester screenshot diff light+dark × ltr+rtl |
| 2 | Toggle is inert until backend sets locale per session | **handoff** to backend-engineer (session middleware) + frontend-engineer (route/link) |
| 3 | Should the admin default to `ar` (site default is `ar`, `i18n.tsx:373`–`:384`)? Currently `en` (`config/app.php:81`) | **product owner decision** — not taken here |
| 4 | Link (`GET`, `aria-current`) vs button (`POST`, `aria-pressed`) for the toggle | backend-engineer + frontend-engineer pick one before build (§3.2) |
| 5 | Recommended primary ramp changes *every* primary surface (buttons, badges, focus rings, checkboxes, links) | intentional (finding 6); visual-regression pass required |
| 6 | Hover-direction divergence from site CTA (§5) | accept or ask owner; no CSS override recommended |
| 7 | New control in topbar-end re-uses the 320px budget (§3.4) | re-run budget whenever topbar-end changes |

---

## 9. Evidence

```
$ php artisan tinker --execute='… bootCurrentPanel(); … ButtonComponent::make()->getColorMap($p) …'
runtime primary-600 = #4b79e3 ; white on it = 4.05
DARK primary btn as shipped: #4b79e3 / #ffffff = 4.05
LIGHT primary btn as shipped: #7facff / #16264b = 7.03
current sidebar default (lg, transparent over gray-50) = #fafafa vs #fafafa -> 1
logo ink #0d91d7 on white topbar = 3.43 | on #18181b = 5.51
Filament WCAG_AA_TEXT = 4.5

$ php artisan tinker --execute='… register recommended ramp … getColorMap …'
map: bg=600 text=50 hoverBg=500 hoverText=50 | darkBg=600 darkText=50 darkHoverBg=500 darkHoverText=50
LIGHT btn #1d4ed8 / #eff6ff = 6.25   DARK btn #1d4ed8 / #eff6ff = 6.25
LIGHT hov #2563eb / #eff6ff = 4.78   DARK hov #2563eb / #eff6ff = 4.78

$ php artisan tinker --execute='… pairs for sidebar/toggle …'
item label #1c1917 on #ffffff = 18.64 | group #57534e on #ffffff = 7.73 | icon #57534e on #ffffff = 7.73
icon gray-400 #9f9fa9 on #ffffff = 2.58 (UI 3:1)
ACTIVE default bg gray-100 #f4f4f5 vs white = 1.1 | pill #1d4ed8 + #ffffff = 6.79
border #8b857a vs white = 3.61 | vs canvas #f6f5f1 = 3.32 | white sidebar vs canvas = 1.09
dark: label #f2f4f8 on #1d2431 = 15.1 | group #979eab = 6.26 | icon #b8bfcb = 9.1
pill #2563eb vs sidebar = 3.2 | white on #2563eb = 5.18 | border #6b7488 = 3.57 / 4.37
toggle light: inactive #57534e on #f6f5f1 = 7.11 | active 6.79 | focus #2563eb = 5.18 / 4.76
toggle dark:  inactive #979eab on #0b0e14 = 7.67 | active 5.18 | focus #60a5fa = 7.52 / 8.09

$ node -e '…byte positions in public/css/filament/filament/app.css…'
properties@66 theme@1242 base@3708 components@7666 utilities@622545
.fi-sidebar{ at 587162
components span: 7666 -> 622545 | sidebar inside components layer: true

$ grep -n "focus-visible" vendor/filament/filament/resources/css/components/sidebar.css
36: … hover:bg-gray-100 focus-visible:bg-gray-100 …   (group dropdown trigger)
195: … hover:bg-gray-100 focus-visible:bg-gray-100 …  (item, has-url)
256: … hover:bg-gray-100 focus-visible:bg-gray-100 …  (footer user button)
(no focus-visible:ring anywhere in this file; .fi-icon-btn does have one —
 vendor/filament/support/resources/css/components/icon-button.css:6)
```

Selector/file citations used above are cited inline at first use. Everything else is an assumption and is listed as a risk in §8.

---

## 10. Handoff

Full transfer document: `audits/2026-10-08-handoff-ux-designer-to-frontend-engineer.md` (same directory). The backend-owned items (session locale middleware, locale route contract, translation file moves) are enumerated there.
