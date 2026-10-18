# Design Spec: Dashboard restyle — ModernAdmin template language (Filament v5)

**Agent:** ux-designer · **Date:** 2026-10-08 · **Scope:** `randestate/backend` admin dashboard (`/admin`) — widgets, table, page chrome restyled to the BootstrapMade *ModernAdmin* design language, via Blade widget views + unlayered CSS in the existing admin-chrome stylesheet.
**State:** spec complete — **no PHP, CSS, or Blade file was edited** (read-only investigation; this file is the deliverable).
**Method:** every colour pair below is a *computation*. Ratios are computed by Filament's own implementation (`Color::calculateContrastRatio`, threshold `Color::WCAG_AA_TEXT = 4.5`, `vendor/filament/support/src/Colors/Color.php:15,536`) via `php artisan tinker`. Alpha composites (rgba over base) are blended in Python sRGB, then passed through Filament's calculator. Template values are quoted from the cached ModernAdmin assets (see Sources). Selectors are quoted from the **compiled** `backend/public/css/filament/filament/app.css` and vendor sources, so every rule below can be checked without a browser. No browser and no AT was available — §7 lists what only a render can confirm.

**Sources (short forms used below):**
- `TPL:LINE` — ModernAdmin CSS: `/home/admin/.local/share/opencode/tool-output/tool_11b6ef21a001knCZvO12DbftHJ`
- `TPLH:LINE` — ModernAdmin dashboard HTML: `/home/admin/.local/share/opencode/tool-output/tool_11b6c7497001YA7d4lWvgIrKQ5`
- `chrome:LINE` — `backend/resources/views/filament/panels/admin-chrome.blade.php` (the stylesheet we extend)
- `prior` — prior spec `audits/2026-10-08-ux-designer-admin-sidebar-spec.md` (contrast-audited, implemented — this spec amends it where noted and never silently contradicts it)

---

## Summary — findings, worst first

| # | Severity | Finding | Location | Measured |
|---|----------|---------|----------|----------|
| 1 | **Medium (a11y)** | Stat-card **description icon** renders `gray-400` on white — below 3:1 non-text minimum | `.fi-icon` base colour (`app.css` compiled `.fi-icon{color:var(--gray-400)}`), used inside `.fi-wi-stats-overview-stat-description` (`vendor/filament/widgets/resources/views/stats-overview-widget/stat.blade.php:47`) | `#a3a3a3`/`#ffffff` = **2.48 ✗** (needs 3.0) |
| 2 | **Medium (a11y)** | Table **sort icons** `gray-400` on header band — below 3:1 | `vendor/filament/tables/resources/css/header-cell.css:61` | `#a3a3a3`/`#f8fafc` ≈ **2.49 ✗** (needs 3.0) |
| 3 | **Medium (prior finding 11 still open)** | Topbar/content **seam invisible**: Filament ships `shadow-xs ring-gray-950/5` ≈ 1.03:1 against white | compiled `.fi-topbar` (`app.css`), from `topbar.css:10` | ring ≈ **1.03 ✗** |
| 4 | Low (template fidelity) | Sidebar is **white**, template signature is navy `#051831` | `chrome:7` (`--admin-sidebar: #ffffff`) vs `TPL:111` (`--sidebar-bg: #051831`) | — |
| 5 | Low (template fidelity) | Canvas is **warm** `#f6f5f1`, template signature is cool `#f0f4f9` | `chrome:6` vs `TPL:80` (`--background-color: #f0f4f9`) | — |
| 6 | Low (template fidelity) | Card language differs: Filament `rounded-xl` (12px) + ring, template `0.375rem` (6px) + 1px border + `shadow-sm`; welcome band = solid gradient vs template translucent card; stat labels sentence-case vs template 13px uppercase; value 30px/600 vs 28px/700; page heading 30px/700 vs 24px/600; topbar 64px vs 60px; table th sentence-case vs template 12px uppercase | see §2 | see §1 |
| 7 | Info (rejected, do not adopt) | **Template's own status colours fail WCAG AA** — its stat tiles and success badge are below 4.5 (tiles are icon-only → 3:1 floor, and even that fails for warn/succ) | `TPL:7424`–`7447`, `TPL:97` (`--success-color: #22c55e`) | `#f59e0b`/`#fef3c7` = **1.91 ✗**, `#22c55e`/`#dcfce7` = **2.06 ✗**, `#ef4444`/`#fee2e2` = **3.12 ✗** (3:1) |

Everything below the fold is the fix for these, expressed as tokens + selectors.

---

## 0. Decisions at a glance

| Question | Decision |
|---|---|
| Sidebar dark or white? | **Dark navy `#051831` in light mode** (template exact); dark mode stays prior-audited `#1d2431`. Colours only — **no** full-height/fixed-sidebar surgery (§3). |
| Canvas warm or cool? | **Cool `#f0f4f9`** (template exact) — navy↔cool pairing is the template's identity; brand cohesion is carried by the primary ramp and logo, not the canvas. Amendment to `prior` §1.1. |
| Active nav pill | **Solid `#2563eb` + white** — template's own 25 % tint measures 1.28:1 ✗; brand-600 pill measures 2.77 ✗ (§1.5). |
| Fonts | **Reject Roboto** — no new webfont dependency; keep system stack (constraint). |
| Badges, buttons, search, user menu, modals, toasts | **Do not touch** — shipped pairs already AA (§5). |

---

## 1. Token mapping — adopt / adjust / reject

All values are CSS custom properties declared in `chrome` (`:root` / `.dark`). Components below may not carry raw hex except where a token is explicitly defined. Token **names** extend the prior spec's `--admin-*` family.

### 1.1 Core tokens (amendments + additions)

| Token | Light | Dark | Status | Source / purpose |
|---|---|---|---|---|
| `--admin-canvas` | `#f0f4f9` | `#0b0e14` (unchanged) | **adjust** (was `#f6f5f1`) | `TPL:80` `--background-color` — page canvas (`.fi-body`) |
| `--admin-sidebar` | `#051831` | `#1d2431` (unchanged, prior-audited) | **adjust** (was `#ffffff`) | `TPL:111` `--sidebar-bg` — sidebar + mobile drawer fill |
| `--admin-line` | `#8b857a` | `#6b7488` (unchanged) | adopt (prior-audited) | prior §1.1 — sidebar hairline, toggle border, **and now the topbar seam** |
| `--admin-track` | `#f0f4f9` | `#0b0e14` (unchanged) | **adjust** (was `#f6f5f1`) | follows canvas; EN/ع toggle track |
| `--admin-heading` | `#0f172a` | `#f8fafc` | **new** | `TPL:82` `--heading-color` — stat value, welcome name, page + table headings |
| `--admin-subtle` | `#64748b` | `#94a3b8` | **new** | `TPL:87` `--muted-color` — stat labels, descriptions, th text |
| `--admin-band-muted` | `#475569` | `#94a3b8` | **new** | muted that clears 4.5 on the welcome gradient's **darkest** corner (§2.3); `--admin-subtle` fails there (3.43 ✗) |
| `--admin-card-bg` | `#ffffff` | `#1e293b` | **new** | `TPL:160-161` `--card-bg` — stat/table cards in dark mode (replaces Filament `gray-900`) |
| `--admin-card-line` | `#e2e8f0` | `#334155` | **new** | `TPL:89` `--border-color` — card borders, table header border, header-band seam |
| `--admin-card-shadow` | `0 1px 2px 0 rgb(0 0 0 / 0.05)` | `0 1px 3px 0 rgb(0 0 0 / 0.3)` | **new** | `TPL:51` / `TPL:163` — replaces Filament ring+shadow on cards |
| `--admin-card-shadow-lg` | `0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1)` | same | **new** | `TPL:53` `--shadow-lg` — stat-card hover lift only |
| `--admin-card-radius` | `0.375rem` (6px) | same | **new** | `TPL:43` `--radius-lg` — cards; template welcome/stat icons use `--radius-md` = `0.25rem` (`TPL:42`) |
| `--admin-th-bg` | `#f8fafc` | `#0f172a` | **new** | `TPL:125/188` `--table-header-bg` |
| `--admin-th-fg` | `#64748b` | `#94a3b8` | **new** | th text + sort icon colour (same value as `--admin-subtle`; separate name so table and prose can diverge later) |
| `--admin-row-line` | `#f1f5f9` | `rgba(255,255,255,0.05)` | **new** | `TPL:126/190` `--border-color-light` / `--table-hover-bg` light; dark keeps Filament's shipped `divide-white/5` behaviour |
| `--admin-row-hover` | `#f1f5f9` | `#334155` | **new** | `TPL:126/189` `--table-hover-bg` |
| `--admin-topbar-line` | `#8b857a` | `#6b7488` | **new** | topbar bottom seam — **adjust: template's `--header-border: #e2e8f0` rejected at 1.23:1 ✗**, reuse the prior-audited hairline (3.61 white / 3.28 canvas) and close `prior` finding 11 |

Prior tokens **`--admin-label`** and **`--admin-group`** are deleted — their only consumers were sidebar rules, which move to the sidebar-scoped tokens in §1.2 (`chrome:50-55`). Prior tokens `--admin-muted` (7.02 on new track), `--admin-hover-bg`, `--admin-active-bg` (`#1d4ed8`), `--admin-active-fg`, `--admin-focus` (`#2563eb`) keep their jobs **for the topbar locale toggle only** — `chrome:111-157` unchanged.

### 1.2 Sidebar-scoped tokens (new — the navy island)

The sidebar becomes a self-contained dark surface in *both* modes, so its foregrounds get their own namespace instead of re-using topbar tokens:

| Token | Light (on `#051831`) | Dark (on `#1d2431`) | Purpose |
|---|---|---|---|
| `--admin-side-fg` | `rgba(255,255,255,0.85)` | `#f2f4f8` | nav item labels (= `TPL:113` `--sidebar-text`) |
| `--admin-side-group` | `rgba(255,255,255,0.60)` | `#979eab` | section group labels (= `TPL:114` `--sidebar-text-muted`; template's *heading* shade `.4` rejected — §1.5) |
| `--admin-side-icon` | `rgba(255,255,255,0.70)` | `#b8bfcb` | nav item icons (= `TPL:119` `--sidebar-icon-color`) |
| `--admin-side-hover` | `rgba(255,255,255,0.08)` | `rgba(96,165,250,0.14)` | hover fill (= `TPL:117`; dark = prior `--admin-hover-bg`) |
| `--admin-side-active` | `#2563eb` | `#2563eb` | active nav pill (solid — §1.5) |
| `--admin-side-on-active` | `#ffffff` | `#ffffff` | text/icon on active pill |
| `--admin-side-focus` | `#60a5fa` | `#60a5fa` | focus ring (must clear 3:1 **on navy**; `#2563eb` only makes 3.44/3.62 ✓ but visually dim — `#60a5fa` measured below) |

### 1.3 Shape / type tokens (adopt-or-reject)

| Template token | Value | Decision | Rationale |
|---|---|---|---|
| `--header-height` | `60px` (`TPL:66`) | **adopt** | Filament `--topbar-height: 4rem` (64px) defined on `.fi-body` (`topbar.css:2`, compiled `.fi-body{--topbar-height:4rem}`) — one unlayered override re-points all 7 usages (topbar min-height, desktop sidebar `top`/`height` at `sidebar.css:75`, drawer header `sidebar.css:131`, scroll-margin `base.css:12`, layout `layout.css:11,36`) |
| `--header-shadow` | `none` + `1px border-color` (`TPL:105-107`) | **adopt (line via `--admin-topbar-line`)** | see finding 3; kills Filament's `shadow-xs ring-gray-950/5` via `box-shadow: none` (the ring is part of the box-shadow composition) |
| Font family | Roboto | **reject** | no new webfont dependency (constraint); system stack stays |
| Radius scale | `0.125/0.25/0.375/0.5/0.625rem` (`TPL:40-44`) | **adopt 6px for cards, 4px for stat tiles** | Filament cards `rounded-xl` = 12px → template `--radius-lg` 6px; icon tile `--radius-md` 4px (`TPL:7423`) |
| Sidebar width | `280px` (`TPL:67`) | **reject** | structural; Filament ships `20rem` (320px) — §5 |
| Sidebar/header fixed layout | `.sidebar` fixed (`TPL:2436`), `.header { position: fixed; left: var(--sidebar-width) }` (`TPL:1476-1500`), `.main-content` margin-left (`TPL:3360`) | **reject** | §3 — topbar z-30 over sidebar `lg:z-20`, mobile drawer interplay, unverifiable blind |

### 1.4 Stat tile tints (per-stat classes)

Construction: **light = solid palette-50 bg + palette-700 fg** (the exact construction Filament gives its own badges); **dark = palette-400 @10 % over the card + palette-400 fg**. Palette hexes are Filament's registered palettes (panel primary map at `AdminPanelProvider.php:44-56`; others from `Color::{Green,Amber,Red}` via tinker).

| Tint class | Light bg | Light fg | Ratio | Dark bg (over `#1e293b`) | Dark fg | Ratio |
|---|---|---|---|---|---|---|
| `.admin-stat-tint-primary` | `#eff6ff` | `#1d4ed8` | **6.25 ✓** | `rgba(96,165,250,0.10)` → `#25354e` | `#60a5fa` | **5.17 ✓** |
| `.admin-stat-tint-warning` | `#fffbeb` | `#bb4d00` | **4.86 ✓** | `rgba(251,191,36,0.10)` → `#353735` | `#ffb900` | **7.38 ✓** |
| `.admin-stat-tint-success` | `#f0fdf4` | `#008236` | **4.68 ✓** | `rgba(74,222,128,0.10)` → `#1c3b41` | `#05df72` | **7.10 ✓** |
| `.admin-stat-tint-danger` | `#fef2f2` | `#c10007` | **5.83 ✓** | `rgba(248,113,113,0.10)` → `#352f3f` | `#ff6467` | **4.70 ✓** |

- All ≥ 4.5:1 (AA even as text; the content is icon-only → 3:1 floor, but we hold 4.5).
- **`info` tint rejected**: Filament's info palette is blue (`Color::Blue`), which visually duplicates our primary ramp — two near-identical blues side by side is noise (§5).
- Dark composites are only valid on the `#1e293b` dark card — §2.4 sets that card bg in the same patch.
- Tints are **decorative**: the label text is authoritative (colour is never the sole carrier — labels + values are text).

### 1.5 Rejected template values (measured, do not adopt)

| Template value | Where | Ratio | Why rejected |
|---|---|---|---|
| `--sidebar-heading-color: rgba(255,255,255,0.4)` → renders `#697483` | `TPL:118`, group labels | **3.99 ✗** (needs 4.5 for text) | use template's own `--sidebar-text-muted` `.60` → **7.50 ✓** |
| `--sidebar-active-bg: rgba(26,102,196,0.25)` → `#0a2c56` | `TPL:116` | fill vs navy **1.28 ✗** (state indicator needs 3:1); white text on it 13.9 ✓ but the *pill itself* is invisible | solid `#2563eb`: fill **3.62 ✓**, white **5.18 ✓** |
| Active pill in brand-600 `#1d4ed8` | (alternative considered) | vs navy **2.77 ✗** | `#2563eb` is the lightest ramp step that clears 3:1 on navy and 4.5 with white |
| `--header-border: var(--border-color)` = `#e2e8f0` | `TPL:107` | vs white topbar **1.23 ✗** | leaves `prior` finding 11 (invisible seam) open; use `--admin-topbar-line` `#8b857a` → **3.61 / 3.28** ✓ both sides |
| Tile fg = status-500 (`#f59e0b`, `#22c55e`, `#ef4444`) on `*-light` bg | `TPL:7429-7447` | **1.91 / 2.06 / 3.12 ✗** | §1.4 uses 700-on-50 pairs |
| Success badge `#22c55e` on `#dcfce7` | `TPL:97,121` | **2.06 ✗** | keep Filament's badge (§5) |
| Dark sidebar `#1e293b` | `TPL:174` | n/a | prior-audited `#1d2431` already ships and reads identically; no churn |
| Dark topbar/header `#1e293b` | `TPL:171` | n/a | prior-audited Filament `#18181b` + `#6b7488` seam = 4.06 ✓; changing bg would invalidate `prior` §1.2 rows |

### 1.6 Contrast table (computed — all pairs this spec introduces)

**Text ≥ 4.5:1 — light**

| Pair | Ratio |
|---|---|
| sidebar label `rgba(255,255,255,.85)` → `#dadce0` / navy `#051831` | **13.80 ✓** |
| sidebar group `.60` → `#9ba3ad` / navy | **7.50 ✓** |
| sidebar label on hover fill `#192a41` | **11.29 ✓** |
| active pill `#ffffff` / `#2563eb` | **5.18 ✓** |
| locale toggle inactive `#57534e` / track `#f0f4f9` | **7.02 ✓** (prior was 7.11 on `#f6f5f1`) |
| locale toggle active `#ffffff` / `#1d4ed8` | **6.79 ✓** (prior, unchanged) |
| welcome name `#0f172a` / darkest gradient corner `#d0dbf4` | **13.78 ✓** |
| welcome eyebrow+tagline `#475569` / `#d0dbf4` (and light corner `#e5ecf7`) | **5.58 ✓ / 6.49 ✓** |
| stat label + description `#64748b` / white | **4.72 ✓** |
| stat value `#0f172a` / white | **18.96 ✓** |
| table th `#64748b` / `#f8fafc` | **4.52 ✓** |
| table body `#0a0a0a` / white (shipped, unchanged) | **20.67 ✓** |
| page heading `#0f172a` / canvas `#f0f4f9` | **17.22 ✓** |

**Text ≥ 4.5:1 — dark**

| Pair | Ratio |
|---|---|
| sidebar label `#f2f4f8` / `#1d2431` (prior) | **15.10 ✓** (prior §1.2) |
| sidebar group `#979eab` / `#1d2431` (prior) | **6.26 ✓** (prior §1.2) |
| active pill `#ffffff` / `#2563eb` (prior) | **5.18 ✓** (prior §1.2) |
| welcome name `#f8fafc` / dark gradient corner `#182536` | **15.76 ✓** |
| welcome muted `#94a3b8` / `#182536` | **6.53 ✓** |
| stat label `#94a3b8` / card `#1e293b` | **6.16 ✓** |
| stat value `#f8fafc` / `#1e293b` | **14.86 ✓** |
| table th `#94a3b8` / `#0f172a` | **7.52 ✓** |
| page heading `#f8fafc` / canvas `#0b0e14` | **19.45 ✓** |

**UI / boundaries / focus ≥ 3:1**

| Pair | Ratio |
|---|---|
| sidebar hairline `#8b857a` vs navy / vs canvas | **5.21 ✓ / 3.28 ✓** |
| navy sidebar vs cool canvas (informational) | **17.06** |
| active pill fill `#2563eb` / navy (light) | **3.62 ✓** |
| active pill fill `#2563eb` / `#1d2431` (dark, prior) | **3.20 ✓** |
| focus `#60a5fa` / navy (light), / `#1d2431` (dark) | **7.48 ✓ / 6.61 ✓** |
| focus `#2563eb` on white topbar (toggle, prior) | **5.18 / 4.76 ✓** (prior §1.2) |
| topbar seam `#8b857a` vs white / vs canvas | **3.61 ✓ / 3.28 ✓** |
| sidebar icons `rgba(255,255,255,.70)` → `#b4bac1` / navy | **9.75 ✓** |
| drawer logo ink `#0d91d7` / navy | **5.48 ✓** |
| hover fill `#192a41` / navy (informational) | 1.22 — hover is not the sole state cue (cursor + focus ring + active pill carry state; precedent: `prior` accepted 1.19 blue-tint-on-white hover) |

**Structural fills (informational — not WCAG-governed)**: white card / canvas = 1.10 · `#e2e8f0` border / white = 1.23 · `#f8fafc` th / white = 1.04 · dark card `#1e293b` / `#0b0e14` = 1.31. These are the template's own relationships (`TPL:125,160`); they separate planes, the *text* ratios above do the legibility work.

---

## 2. Component CSS specs

**Target file for every rule below:** `backend/resources/views/filament/panels/admin-chrome.blade.php` (unlayered `<style>` — Filament's CSS is in `@layer components/utilities`, so unlayered declarations win regardless of specificity; this is the file's stated premise at `chrome:2-3`). Two PHP files also change (§2.4, §2.6). No `npm`/`vite` build: this stylesheet ships inline via the `STYLES_AFTER` render hook (`AdminPanelProvider.php:90-93`).

### 2.0 Token block (edit `:root` and `.dark` in `chrome:5-31`)

```css
:root {
    /* changed */
    --admin-canvas: #f0f4f9;
    --admin-sidebar: #051831;
    --admin-track: #f0f4f9;
    /* new */
    --admin-heading: #0f172a;
    --admin-subtle: #64748b;
    --admin-band-muted: #475569;
    --admin-card-bg: #ffffff;
    --admin-card-line: #e2e8f0;
    --admin-card-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    --admin-card-shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    --admin-card-radius: 0.375rem;
    --admin-th-bg: #f8fafc;
    --admin-th-fg: #64748b;
    --admin-row-line: #f1f5f9;
    --admin-row-hover: #f1f5f9;
    --admin-topbar-line: #8b857a;
    /* sidebar-scoped */
    --admin-side-fg: rgba(255, 255, 255, 0.85);
    --admin-side-group: rgba(255, 255, 255, 0.60);
    --admin-side-icon: rgba(255, 255, 255, 0.70);
    --admin-side-hover: rgba(255, 255, 255, 0.08);
    --admin-side-active: #2563eb;
    --admin-side-on-active: #ffffff;
    --admin-side-focus: #60a5fa;
    /* unchanged: --admin-line, --admin-label→DELETE, --admin-muted, --admin-group→DELETE,
       --admin-hover-bg, --admin-active-bg, --admin-active-fg, --admin-focus */
}
.dark {
    /* changed: none (canvas/sidebar/track/muted/etc. keep prior-audited values) */
    --admin-heading: #f8fafc;
    --admin-subtle: #94a3b8;
    --admin-band-muted: #94a3b8;
    --admin-card-bg: #1e293b;
    --admin-card-line: #334155;
    --admin-card-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.3);
    --admin-th-bg: #0f172a;
    --admin-th-fg: #94a3b8;
    --admin-row-line: rgba(255, 255, 255, 0.05);
    --admin-row-hover: #334155;
    --admin-topbar-line: #6b7488;
    --admin-side-fg: #f2f4f8;
    --admin-side-group: #979eab;
    --admin-side-icon: #b8bfcb;
    --admin-side-hover: rgba(96, 165, 250, 0.14);
    --admin-side-active: #2563eb;
    --admin-side-focus: #60a5fa;
}
```

### 2.1 Sidebar (colour-only; re-point existing rules at `chrome:39-86`)

| Selector (exists today) | Change |
|---|---|
| `.fi-sidebar` (`chrome:39-42`) | **no selector change** — `background-color: var(--admin-sidebar)` now resolves to navy; keep `border-inline-end: 1px solid var(--admin-line)` (prior decision: boundary must clear 3:1 on both sides — 5.21 navy / 3.28 canvas ✓) |
| `.fi-body-has-topbar .fi-sidebar-header` (`chrome:45-47`) | none — follows `--admin-sidebar` (drawer header = navy) |
| `.fi-sidebar-group-label` (`chrome:50-52`) | `color: var(--admin-side-group)` (was `--admin-group`) |
| `.fi-sidebar-item-btn` (`chrome:54-56`) | `color: var(--admin-side-fg)` (was `--admin-label`) |
| `.fi-sidebar-item-btn > .fi-icon` (`chrome:58-60`) | `color: var(--admin-side-icon)` (was `--admin-muted`) |
| hover/focus-visible fill (`chrome:66-69`) | `background-color: var(--admin-side-hover)` |
| `[aria-current="page"]` fills + fg (`chrome:71-80`) | `background-color: var(--admin-side-active)`; fg/icon/label `var(--admin-side-on-active)` |
| focus outline (`chrome:83-86`) | `outline: 2px solid var(--admin-side-focus)` |
| **new** | `.fi-body-has-topbar .fi-sidebar-header .fi-logo img { filter: brightness(0) invert(1); }` — template inverts its sidebar logo (`TPL:2523-2524`); drawer header is now navy so the cyan ink (`#0d91d7`, 5.48 ✓ on navy) flips to white for template parity. Desktop topbar logo untouched. |

Transitions/touch-target rules at `chrome:88-109` unchanged (they only reference state classes).

### 2.2 Topbar + page heading

```css
/* 60px header — template --header-height (TPL:66) */
.fi-body { --topbar-height: 60px; }          /* .fi-body bg rule at chrome:35-37 stays */

/* seam: kills Filament shadow-xs + ring-gray-950/5, adds audited hairline */
.fi-topbar { box-shadow: none; border-bottom: 1px solid var(--admin-topbar-line); }

/* template page-title 1.5rem/600 (overrides compiled text-2xl→sm:text-3xl font-bold tracking-tight) */
.fi-header-heading { font-size: 1.5rem; font-weight: 600; letter-spacing: 0; color: var(--admin-heading); }
```

- `--topbar-height` is defined on `.fi-body` by Filament (`topbar.css:2`), so this single unlayered declaration re-points topbar min-height, desktop sidebar offset, drawer header height, scroll-margin and layout min-heights together — no 4 px desync (see §7 item 2).
- Dark topbar **background stays** `#18181b` (prior-audited; §1.5).
- Breadcrumbs: not enabled in this panel — nothing to spec.

### 2.3 Welcome card (rewrite `backend/resources/views/filament/widgets/welcome-band.blade.php`)

Current: inline-styled solid gradient (`welcome-band.blade.php:1`). Target: template `.welcome-card` (`TPL:7344-7347` — accent `color-mix` 15 %→5 % gradient, 1 px accent-20 % border, on `.card` = 6 px radius, `--card-body` padding `1.5rem` at `TPL:4681-4683`).

**New markup** (copy keys unchanged — §4):

```blade
<div class="admin-band">
    <p class="admin-welcome-eyebrow">{{ __('admin.band.eyebrow') }}</p>
    <h2 class="admin-band-name">{{ __('admin.band.welcome', ['name' => auth()->user()?->name ?? 'admin']) }}</h2>
    <p class="admin-band-tagline">{{ __('admin.band.tagline') }}</p>
</div>
```

Keep the class `admin-welcome-eyebrow` — the existing uppercase rule + Arabic reset (`chrome:161-169`) already target it. Add:

```css
.admin-band {
    padding: 1.5rem;                                        /* TPL:4682 card-body */
    border: 1px solid rgba(29, 78, 216, 0.20);              /* TPL:7346 accent @20% */
    border-radius: var(--admin-card-radius);
    background: linear-gradient(135deg, rgba(29, 78, 216, 0.15), rgba(29, 78, 216, 0.05));
}
.admin-band-eyebrow { font-size: 0.75rem; font-weight: 600; color: var(--admin-band-muted); }
.admin-band-name { margin: 4px 0; font-size: 1.5rem; font-weight: 600; line-height: 1.3; color: var(--admin-heading); }
.admin-band-tagline { margin: 0; font-size: 1rem; color: var(--admin-band-muted); }

.dark .admin-band {
    border-color: rgba(96, 165, 250, 0.20);
    background: linear-gradient(135deg, rgba(96, 165, 250, 0.15), rgba(96, 165, 250, 0.05));
}
```

- Corners blended over canvas: 15 % = `#d0dbf4`, 5 % = `#e5ecf7` — all three text pairs measured against the **darker** corner (§1.6).
- Template's `.welcome-greeting/.welcome-name/.welcome-date` anatomy (`TPL:7353-7376`) maps to our three lines; its date-with-icons is **not** adopted (§4).
- Shadow: none (template welcome-card carries only `.card`'s `shadow-sm` — but its translucent fill + border already reads as the surface; using `--admin-card-shadow` is acceptable either way; spec = **apply `--admin-card-shadow`** for card parity).

### 2.4 Stat cards (6 × — CSS + 6 one-line PHP edits)

**PHP — `backend/app/Filament/Widgets/DashboardStats.php:33-61`**, add to each `Stat::make(...)` chain (extra attributes merge into the root via `$getExtraAttributeBag()->class(['fi-wi-stats-overview-stat'])` — `stat.blade.php:26-31`; `Stat` inherits `HasExtraAttributes` from `Filament\Schemas\Components\Component`):

| Stat | `->extraAttributes(...)` | Line |
|---|---|---|
| Listings | `['class' => 'admin-stat-tint-primary']` | `DashboardStats.php:33-36` |
| Featured | `['class' => 'admin-stat-tint-warning']` | `:38-41` |
| Contacts | `['class' => 'admin-stat-tint-success']` | `:43-46` |
| Property requests | `['class' => 'admin-stat-tint-danger']` | `:48-51` |
| Entrustments | `['class' => 'admin-stat-tint-primary']` | `:53-56` |
| Subscribers | `['class' => 'admin-stat-tint-success']` | `:58-61` |

(Tints are decorative emphasis; the label text is authoritative. `info` rejected — §1.4.)

**CSS:**

```css
/* card: template .card (6px + 1px border + shadow-sm) replaces Filament rounded-xl + ring */
.fi-wi-stats-overview-stat {
    background-color: var(--admin-card-bg);
    border: 1px solid var(--admin-card-line);
    border-radius: var(--admin-card-radius);
    box-shadow: var(--admin-card-shadow);
}
.dark .fi-wi-stats-overview-stat { background-color: var(--admin-card-bg); border-color: var(--admin-card-line); box-shadow: var(--admin-card-shadow); }

/* label row: template .stat-card-header = label left, 40px icon tile right (TPL:7399-7405, 7414-7423) */
.fi-wi-stats-overview-stat-label-ctn { flex-direction: row-reverse; justify-content: space-between; }
.fi-wi-stats-overview-stat-label {
    font-size: 0.8125rem; font-weight: 500; letter-spacing: 0.02em;
    text-transform: uppercase; color: var(--admin-subtle);
}
html[lang="ar"] .fi-wi-stats-overview-stat-label { text-transform: none; letter-spacing: 0; }

/* icon tile 40×40, radius 4px, icon 18px (TPL:7414-7422) */
.fi-wi-stats-overview-stat-label-ctn > .fi-icon {
    display: grid; place-items: center; flex-shrink: 0;
    width: 40px; height: 40px; border-radius: 0.25rem;
}
.fi-wi-stats-overview-stat-label-ctn > .fi-icon > svg { width: 1.125rem; height: 1.125rem; }

/* value: template .stat-card-value 28px/700 (TPL:7449-7456) — replaces text-3xl/600/tracking-tight */
.fi-wi-stats-overview-stat-value { font-size: 1.75rem; font-weight: 700; line-height: 1.2; letter-spacing: 0; color: var(--admin-heading); }

/* description: token colour; icon fix (finding 1 — default gray-400 = 2.48 ✗) */
.fi-wi-stats-overview-stat-description { color: var(--admin-subtle); }
.fi-wi-stats-overview-stat-description > .fi-icon { color: var(--admin-subtle); }   /* 4.72 ✓ */

/* tint tiles — values from §1.4 */
.admin-stat-tint-primary   .fi-wi-stats-overview-stat-label-ctn > .fi-icon { background-color: #eff6ff; color: #1d4ed8; }
.admin-stat-tint-warning   .fi-wi-stats-overview-stat-label-ctn > .fi-icon { background-color: #fffbeb; color: #bb4d00; }
.admin-stat-tint-success   .fi-wi-stats-overview-stat-label-ctn > .fi-icon { background-color: #f0fdf4; color: #008236; }
.admin-stat-tint-danger    .fi-wi-stats-overview-stat-label-ctn > .fi-icon { background-color: #fef2f2; color: #c10007; }
.dark .admin-stat-tint-primary .fi-wi-stats-overview-stat-label-ctn > .fi-icon { background-color: rgba(96, 165, 250, 0.10);  color: #60a5fa; }
.dark .admin-stat-tint-warning .fi-wi-stats-overview-stat-label-ctn > .fi-icon { background-color: rgba(251, 191, 36, 0.10); color: #ffb900; }
.dark .admin-stat-tint-success .fi-wi-stats-overview-stat-label-ctn > .fi-icon { background-color: rgba(74, 222, 128, 0.10); color: #05df72; }
.dark .admin-stat-tint-danger  .fi-wi-stats-overview-stat-label-ctn > .fi-icon { background-color: rgba(248, 113, 113, 0.10); color: #ff6467; }

/* template .card-lift on dashboard stat cards (TPLH:752,769) — motion-guarded */
@media (hover: hover) and (prefers-reduced-motion: no-preference) {
    .fi-wi-stats-overview-stat { transition: transform 150ms ease, box-shadow 150ms ease; }
    .fi-wi-stats-overview-stat:hover { transform: translateY(-4px); box-shadow: var(--admin-card-shadow-lg); }
}
@media (prefers-reduced-motion: reduce) {
    .fi-wi-stats-overview-stat { transition: none; }
}
```

Notes: `box-sizing: border-box` is global (preflight `*,::before,::after{box-sizing:border-box}` in `app.css`), so the added 1 px border does not change card height. The icon-tile `row-reverse` reorders only the label row — value/description order untouched. SVG sizing overrides the presentational `width/height` attributes (presentational hints are the lowest cascade origin; a normal unlayered declaration wins).

### 2.5 Recent-listings table (`RecentListingsWidget` renders Filament's standard table — panel-wide rules)

```css
/* container: rounded-xl+ring → template card 6px+border+shadow-sm */
.fi-ta-ctn {
    background-color: var(--admin-card-bg);
    border: 1px solid var(--admin-card-line);
    border-radius: var(--admin-card-radius);
    box-shadow: var(--admin-card-shadow);
}
.dark .fi-ta-ctn { background-color: var(--admin-card-bg); border-color: var(--admin-card-line); box-shadow: var(--admin-card-shadow); }

/* heading band: padding already = template card-header 1rem/1.5rem (container.css:14) — only colour */
.fi-ta-header { border-color: var(--admin-card-line); }
.fi-ta-header-heading { color: var(--admin-heading); }

/* header cells → template .orders-table th: 12px/500/uppercase/muted/8px 16px/header-bg (TPL:7577-7588) */
.fi-ta-header-cell {
    padding: 0.5rem 1rem;
    background-color: var(--admin-th-bg);
    color: var(--admin-th-fg);
    font-size: 0.75rem;
    font-weight: 500;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    border-bottom: 1px solid var(--admin-card-line);
}
html[lang="ar"] .fi-ta-header-cell { text-transform: none; letter-spacing: 0; }
.fi-ta-header-cell .fi-icon { color: var(--admin-th-fg); }              /* sort icon — finding 2 fix: 4.52 ✓ */

/* header/body seam (the divide-y bottom border on <thead>, layered in app.css) */
.fi-ta-table > thead { border-color: var(--admin-card-line); }

/* row dividers → TPL:7541/7596 border-color-light */
.fi-ta-table > tbody > .fi-ta-row { border-color: var(--admin-row-line); }

/* row hover → TPL:126 --table-hover-bg (rows already carry a 75ms hover-gated transition, row.css:1) */
@media (hover: hover) {
    .fi-ta-table > tbody > .fi-ta-row:hover { background-color: var(--admin-row-hover); }
}
@media (prefers-reduced-motion: reduce) {
    .fi-ta-table > tbody > .fi-ta-row { transition: none; }
}

/* density: template orders-table td = 8px 16px (TPL:7595-7600).
   Cell edge insets zeroed so content wrappers alone set the rhythm → uniform 16px gutters. */
.fi-ta-cell { padding: 0; }
.fi-ta-text:not(.fi-inline), .fi-ta-image:not(.fi-inline) { padding: 0.5rem 1rem; }
.fi-ta-cell:has(.fi-ta-actions) { padding: 0.5rem 1rem; }
```

Why each selector is safe:
- `.fi-ta-header-cell` override beats BOTH compiled padding layers (`px-3 py-3.5` and `sm:first-of-type:ps-6` at `header-cell.css:2`) because unlayered beats layered regardless of specificity — uniform `8px 16px` matches template orders-table, and body cells are set to the same gutters, so th/td text aligns (derived: header 16px, body cell 0 + wrapper 16px).
- `.fi-ta-cell { padding: 0 }` neutralises the first/last optical insets (`cell.css:2`) and the `:has()` block paddings (`cell.css:56-66,121-123`) in one rule; the `:has(.fi-ta-actions)` rule restores rhythm around the Edit button (without it, actions cells would define the row height after the density change).
- Dividers come from Tailwind's `divide-y` (`:where()` selectors, layered) — `border-color` on the same element, unlayered, wins; `:where()` has zero specificity so even a bare class rule wins inside/outside layers.
- Stacked mobile mode: thead hides (`table.css:15-30`), cells stack with their own labels (`table.css:170-175`) — **untouched** (§5); the padding rules degrade to 8/16 around stacked content, which is correct.
- The dark divider value deliberately mirrors Filament's shipped `dark:divide-white/5` (template's dark row border `--border-color-light: #1e293b` (`TPL:152`) would be invisible against the card; both are effectively "no divider", so we keep the shipped behaviour via a token).

### 2.6 Where things land — file checklist for the implementer

| File | Edit |
|---|---|
| `backend/resources/views/filament/panels/admin-chrome.blade.php` | §2.0 tokens, §2.1 sidebar re-points + drawer logo, §2.2 topbar/heading, §2.3 band CSS, §2.4 stat CSS, §2.5 table CSS, AR resets |
| `backend/resources/views/filament/widgets/welcome-band.blade.php` | §2.3 markup (drop inline `style`, add `admin-band` classes) |
| `backend/app/Filament/Widgets/DashboardStats.php` | §2.4 `->extraAttributes` × 6 |
| nothing else | §5 |

### 2.7 States matrix

| State | Welcome card | Stat cards | Table rows |
|---|---|---|---|
| Default | gradient + border (§2.3) | white/`#1e293b` card, tinted tile (§1.4) | white/`#1e293b`, `#f1f5f9` dividers |
| Hover | none (static) | lift −4px + `shadow-lg`, **gated** `hover:hover` + `no-preference` | bg `--admin-row-hover`, **gated** `hover:hover` |
| Focus (keyboard) | n/a (not interactive) | n/a (not interactive) | row action buttons keep Filament's focus ring (untouched, §5); sort buttons `ring-primary-600` (header-cell.css:126, our `#1d4ed8` map = 6.25 ✓ vs `#f8fafc`≈6.0) |
| Active/pressed | n/a | n/a | EditAction — Filament default |
| Disabled | n/a | n/a | Filament default |
| Loading | `$isLazy = false` — never skeletons (`WelcomeBand.php:26`, `DashboardStats.php:23`) | same | table re-render uses Filament `animate-pulse` (`container.css` `.fi-loading`) — untouched |
| Empty | n/a | n/a | Filament empty state untouched — heading `gray-950` + description `gray-500` (`empty-state.css:16,21,25`) pass; icon is decorative (WCAG 1.4.11 exempts pure decoration) |
| Error | n/a | n/a | notifications/modals untouched (§5) |

### 2.8 Responsive behaviour

- **< 640 px:** table stacks (`fi-ta-table-stacked-on-mobile`, `table.css:9-45`) — header cells hidden, per-cell labels appear; stat cards 1 column; welcome card full width; sidebar = drawer (navy header + inverted logo).
- **640–1024 px:** table = full table with 8/16 density; stat grid per Filament default (`StatsOverviewWidget::getColumns` returns `['@xl' => 3, '!@lg' => 3]` for 6 stats — `StatsOverviewWidget.php:71-73`); layout logic untouched.
- **> 1024 px:** sidebar navy rail (20rem, unchanged width — §5), topbar 60 px spans above it (z-order untouched), table th uppercase band.
- **200 % zoom:** falls through to the stacked/tablet layouts above; no fixed-height containers introduced anywhere.
- **RTL-locale-in-LTR shell:** shell stays LTR (constraint). Arabic gets `html[lang="ar"]` resets on both new uppercase treatments (labels + th). `row-reverse` icon tile reads "label left, icon right" identically in an LTR shell.

---

## 3. Sidebar decision — dark navy (colours only) vs white

**Decision: adopt the template's navy `#051831` for light mode, as a colour change only.** Justification:

1. **Template fidelity is the explicit mandate.** The navy-vs-cool pairing *is* ModernAdmin's identity (`TPL:111` comment: `/* Sidebar - Dark sidebar for light mode */`); a white sidebar restyled to every other token would still not read as the template.
2. **All foregrounds clear WCAG on navy** — label 13.80, group 7.50, icons 9.75, active pill 3.62 fill / 5.18 text, focus 7.48 (§1.6). The two template values that *don't* clear are adjusted, not adopted (§1.5).
3. **The prior white-siderbar decision (`prior` §2.1) is superseded by its own logic, not contradicted.** `prior` chose white + hairline because a light sidebar on a light canvas was invisible (finding 3, 1.00:1). Navy against `#f0f4f9` is 17.06:1 — the separation problem disappears; the hairline is kept anyway (5.21/3.28 both sides) to honour `prior`'s boundary rule and to match dark mode.
4. **Dark mode keeps `#1d2431`** (prior-audited 15.10/6.26/9.10/3.20/3.57/4.37) — visually equivalent to template `#1e293b`; re-tokenising it buys nothing and would invalidate prior citations.
5. **Full-height/fixed sidebar surgery rejected.** The template's layout is `.sidebar { position: fixed; top: 0 }` (`TPL:2436` area), `.header { position: fixed; left: var(--sidebar-width) }` (`TPL:1476-1500`), `.main-content { margin-left / padding: 32px }` (`TPL:3360,3369`). In Filament the topbar paints *over* the sidebar (`.fi-topbar-ctn` z-30 vs sidebar `lg:z-20`), the sidebar's top/height derive from `--topbar-height` (`sidebar.css:75`), and the mobile drawer shares the same element. Restructuring that blind risks a broken desktop layout and a broken drawer for a difference users do not name. Colours-only gets the template's read at zero structural risk.

---

## 4. EN / AR copy

**No new lang keys are required.** Existing keys cover every string the restyled dashboard renders:

- `backend/lang/en/admin.php:56-60` (`band.eyebrow|welcome|tagline`), `:62-76` (`stats.*`), `:77-84+` (`table.*`)
- `backend/lang/ar/admin.php:55-59` (`band.*`), `:61-75` (`stats.*`), `:76-83+` (`table.*`)

Consequences of that:
- The welcome card keeps the single-string `band.welcome` = `Welcome back, :name` / `مرحباً بعودتك، :name` — the template's two-tone greeting (muted "Welcome back," + heading name, `TPLH:734-735`) would require splitting the key, which would break `AdminDashboardTest.php:38` (`assertSee('Welcome back')`) for no visual gain. **Rejected: split greeting. Rejected: date/time line** (`TPLH:736-739`) — Carbon ships `ar.php` (`vendor/nesbot/carbon/src/Carbon/Lang/ar.php` exists) so it *could* be added key-free, but it adds a fourth line to a card whose three lines already mirror the template anatomy, and an admin dashboard gains nothing from a clock.
- **Uppercase must stay Arabic-safe.** Two new uppercase treatments (stat label §2.4, table th §2.5) each ship with the `html[lang="ar"]` reset — the pattern already proven at `chrome:166-169` (`prior` finding 9: uppercase breaks Arabic letter joining; `dir` stays `ltr` so `lang` is the only locale signal).
- Test strings are untouched: `AdminDashboardTest.php:38-48` asserts `Welcome back`, the tagline, `shown on the homepage`, `wanted ads from visitors`, `newsletter list`, `Recent Listings`, and a property title — all still rendered verbatim by §2.3/§2.5 markup.

---

## 5. Do-not-touch

| Item | Why |
|---|---|
| Filament **badges** (`propertyType`, `is_published`) | Shipped pairs verified: success `#008236`/`#f0fdf4` = **4.68 ✓**, gray `#71717b`/`#fafafa` = **4.59 ✓** (tinker; construction guarantees ≥4.5 — `BadgeComponent.php:16-20` slots text against surface at `Color::WCAG_AA_TEXT`, `ComponentColorMap.php:33-46`). Template's own badge (`#22c55e`/`#dcfce7` = 2.06 ✗) is *worse* — `prior` rule: never adopt a failing template value. Badge radius 6px vs template 2px: rejected with it. |
| Buttons, icon-buttons, links, dropdowns, user menu, search, modals, toasts | Out of scope; primary ramp already audited (`prior` §1.2, CTA 6.25/5.18) |
| Sidebar **width** (20rem) and full-height/fixed layout, header `left: var(--sidebar-width)`, `.main-content` 32px padding | §3 |
| Dark topbar bg `#18181b` | prior-audited; §1.5 |
| Fonts (no Roboto, no new webfont) | constraint |
| `--admin-muted`/`--admin-hover-bg`/`--admin-active-bg`/`--admin-focus` | still the locale-toggle's tokens (`chrome:111-157`); only `--admin-track` changes value |
| `admin-num` (`chrome:171-175`) | price LTR isolation — works, unrelated |
| `admin-welcome-eyebrow` + AR reset (`chrome:161-169`) | reused as-is by §2.3 |
| Lang files | no keys added (§4) |
| `AdminDashboardTest.php` | string assertions must keep passing; no class/gradient assertions exist (grep-verified: only `assertSee` at `:38-48`) |
| Stat/table **grid layout**: `columnSpan = 'full'`, `getColumns()` defaults, `.fi-wi` gap-6, `.fi-page-content` row-gap-8 | layout is already correct — `.fi-wi` gap = 24px equals template's widget rhythm; restyle is colour/typography only |
| Stacked-mode cell labels (`table.css:170-175`), empty state, search toolbar, table filters/sort mechanics, selection cells | ship-paired or absent; not template signatures |
| Logo files, `brandLogoHeight('3rem')` (`AdminPanelProvider.php:32-33`) | `prior` finding 10 decided the size; only the drawer copy gets the invert filter (§2.1) |
| `info` stat tint | §1.4 (blue-on-blue noise) |

---

## 6. Verification checklist

**Commands (run after implementation):**
- [ ] `php artisan test --filter=AdminDashboardTest` — string assertions `AdminDashboardTest.php:38-48` still pass (restyle must not drop/rename copy)
- [ ] `vendor/bin/pint --dirty --format agent` — only `DashboardStats.php` is PHP-touched (§2.4)
- [ ] `php artisan view:clear` — inline `<style>` lives in a Blade view; stale compiled views are the only build step this change has
- [ ] Re-run the contrast spot-check (spec method): `php artisan tinker --execute 'use Filament\Support\Colors\Color; printf("%.2f\n", Color::calculateContrastRatio("#64748b", "#f8fafc"));'` → expect `4.52` (any pair from §1.6 works)
- [ ] `grep -rn 'f6f5f1\|#ffffff.*sidebar' backend/resources/views/filament/panels/admin-chrome.blade.php` → only intentional leftovers (track/sidebar values must be gone)

**Visual matrix (browser — see §7):**
- [ ] light × dark, EN × AR, widths 360 / 768 / 1280 / 1600, browser zoom 200 %
- [ ] Sidebar: navy fill, group labels legible, active pill solid blue, hover, keyboard focus ring `#60a5fa` 2 px visible on navy, drawer (mobile) header navy + logo inverted
- [ ] Topbar: 60 px, hairline seam visible under it, locale toggle active `#1d4ed8`/white unchanged
- [ ] Welcome card: gradient corners, all three text lines legible at the darkest corner, no Arabic letter-joining breakage (`html[lang=ar]`)
- [ ] Stat cards: icon tile right-aligned 40×40 with correct tint per stat, label uppercase (EN) / normal (AR), hover lift, no layout shift when border appeared (1 px, border-box)
- [ ] Table: th band `#f8fafc` uppercase (EN) / normal (AR), 8/16 density, th↔td column alignment at first/last columns, row hover, dividers, sort icon legible, stacked mode (360 px) sane, Edit button not flush to cell edge
- [ ] Dark mode: cards `#1e293b`, tiles at 10 % tints, no `gray-900` leftovers on stat/table cards

**Accessibility:**
- [ ] Keyboard: Tab through sidebar → toggle → table actions → sort; focus always visible (2 px `#60a5fa` on sidebar, Filament rings elsewhere)
- [ ] Contrast spot-check §1.6 table (all values already computed — re-confirm two or three after render, because composites were blended offline)
- [ ] `prefers-reduced-motion: reduce` → no hover lift, no row/sidebar transitions (`chrome:95-99` + new rules)
- [ ] Colour is never sole cue: tile tints decorative (labels + values are text) ✓; active state = pill **and** `aria-current="page"` (already in selector `chrome:71`)
- [ ] Touch targets unchanged: sidebar items (`chrome:101-109`), locale segs (`chrome:138-143` 44 px hit box)

---

## 7. Browser-dependent unknowns (could not be resolved without a render)

1. **Icon-tile alignment** — `row-reverse + space-between` on `.fi-wi-stats-overview-stat-label-ctn` with six different label lengths (EN + AR); maths says label-left/icon-right, only a render proves no wrap/overlap at 1-column mobile widths.
2. **60 px `--topbar-height`** — the override targets the same element Filament defines it on (`.fi-body`, `topbar.css:2`) and all 7 consumers read `var(--topbar-height)`, so offsets should stay in sync; confirm the desktop sidebar has no 4 px gap and `scroll-margin-top` still clears the header (`base.css:12`).
3. **Focus ring choice on navy** — spec uses `#60a5fa` (7.48) over `#2563eb` (3.62, passes but dim on navy); taste check in situ.
4. **Warm hairline `#8b857a`** between navy sidebar and cool canvas — passes on both sides (5.21/3.28) but is warm-on-cool; if it reads dirty, the alternative is dropping the light-mode border entirely (navy/canvas = 17.06) while keeping it in dark mode — that would be a documented `prior` amendment, not a silent one.
5. **Welcome gradient worst corner** — `#d0dbf4` was blended at 15 % alpha in sRGB; confirm real `linear-gradient(135deg, …)` rendering against the eyebrow text.
6. **First/last column alignment after zeroing cell insets** — header 16 px = body 16 px on paper; confirm th/td text share an edge at 768/1280.
7. **Stat grid columns per breakpoint** — `getColumns()` returns `['@xl' => 3, '!@lg' => 3]` (`StatsOverviewWidget.php:71-73`); exact column count at each width is Filament runtime behaviour, not spec'd.
8. **Row hover over the image column / stacked mode** — confirm no sticky-hover artefact on touch (rule is `hover:hover`-gated, but stacking + `position: relative` rows should be eyeballed).
9. **`box-shadow: none` on `.fi-topbar`** — verify no Filament-internal element relied on that shadow for layering (modals/dropdowns use their own stacking contexts; expected no-op).

---

## Handoff notes for frontend-engineer

- Implement in file order: `admin-chrome.blade.php` (§2.0 → §2.5) → `welcome-band.blade.php` (§2.3) → `DashboardStats.php` (§2.4), then run §6 commands.
- Every declaration is unlayered on purpose (`chrome:2-3`) — do not wrap anything in `@layer`, do not add `!important`.
- Raw hex appears only inside the `:root`/`.dark` token block and the four tint pairs (§1.4) — tint hexes are tokenised-by-class, not per-component, so they may stay literal in those eight rules.
- Two new `html[lang="ar"]` resets are mandatory (§2.4, §2.5) — they are the `prior` finding-9 pattern, not optional polish.
- If any selector here does not exist in `app.css`, stop and re-check — every one was read from the compiled bundle; none are guesses.
