# Design Spec: randestate web — bolder refresh + dark mode

**Agent:** `ux_designer` · **Date:** 2026-10-07 · **Scope:** `randestate/frontend` (visual/presentation only — no API, query, routing, or form-submit logic touched)
**Pipeline:** React 19 + Vite + TS + Tailwind **v4.3.3** (CSS-first: token source of truth is the `@theme` block in `src/index.css:24` — no `tailwind.config.*` exists or was created).

---

## Summary

| # | Severity | Finding | Where | Status |
|---|----------|---------|-------|--------|
| 1 | **High** | `.dark { --shadow-* }` overrides were **dead code**: Tailwind inlines shadow token values at build time (`@apply shadow-card` and `shadow-*` utilities both compile to a literal), so `grep 'var(--shadow' dist` returned **0 matches** and no shadow could ever flip with the theme | `src/index.css` (shadow tokens :75-79, :140-144), every component using a shadow | **Fixed** — all 7 shadow usages now read `var(--shadow-*)` (dist: 7 matches) |
| 2 | **High** | Eyebrow text hit **3.62:1** (AA needs 4.5:1 for 12px text): `text-accent #1d4ed8` on an `accent/10` pill blended over the hero's `brand-100` stop `#dbeafe` → `#a3bff5` | `src/index.css:314` (`.eyebrow`), used at `src/pages/Home.tsx:21` | **Fixed** — pill made opaque (`bg-accent-solid`/`text-on-accent`) → **6.70:1**, valid over any background |
| 3 | **Medium** | Component classes were **unlayered**, so `.btn`'s padding silently beat utility overrides (e.g. Home's CTA sizing would render at `py-2.5` instead of `py-3`) — pre-existing | `src/index.css` component classes | **Fixed** — classes live in `@layer components`; verified layer order in dist: `properties(66) → theme(1431) → base(4128) → components(8376) → utilities(22636)` |
| 4 | **Medium** | `.btn-lg` was declared *before* `.btn-secondary` inside the same layer, so it would have lost the cascade for `btn-secondary btn-lg` hero CTAs | `src/index.css:356` | **Fixed in review** — button group ordered `.btn → .btn-secondary → .btn-inverse → .btn-lg`; dist byte offsets confirm: `.btn{`=10449 < `.btn-secondary{`=12329 < `.btn-lg{`=15197 |
| 5 | **Low** | "Back to listings" used a hard-coded `ArrowLeft`, which points *forward* under RTL (gallery/pagination already handle this; this control didn't) — pre-existing | `src/pages/PropertyDetail.tsx` | **Fixed** — `lang === 'ar' ? ArrowRight : ArrowLeft` (same rule as `Pagination.tsx:21-23`); LTR visual unchanged |
| 6 | **Risk** | **No browser available in this environment** — zero visual, keyboard, or screen-reader verification was possible. Everything below is static/build evidence only | all | Not fixable here → handed off |

Full verification output for every command cited: [Verification](#verification).

---

## Detail

### 1. Dead dark-mode shadows (High) — found and fixed

The `.dark` block re-declares `--shadow-card`, `--shadow-card-hover`, `--shadow-pop`, `--shadow-header`, `--shadow-btn` (`src/index.css:140-144`). But component classes consumed them via `@apply shadow-card`, and the Header/Gallery used the `shadow-header`/`shadow-card` **utilities** — Tailwind v4 compiles both to a literal value (`--tw-shadow:0 1px 2px var(--tw-shadow-color,#1c19170d), …`, inlined from `--shadow-card`), so the re-declaration could never reach a single element.

Evidence, before fix:

```
$ grep -o 'var(--shadow-[a-z-]*)' dist/assets/*.css | sort | uniq -c
(no output — 0 matches)
$ grep -o '\.dark{[^}]*' dist/assets/*.css   # overrides existed but pointed nowhere
.dark{…--shadow-card:0 1px 2px #00000080, 0 20px 36px -26px #000000e6; …}
```

Fix — every shadow is now written as plain CSS against the token, never through `@apply`/utility:

| Consumer | Now reads |
|---|---|
| `.card` (`src/index.css:324`) | `box-shadow: var(--shadow-card)` |
| `.card-hover` (:335) | `box-shadow: var(--shadow-card-hover)` |
| `.btn` (:341), `.btn-inverse` (:351) | `box-shadow: var(--shadow-btn)` |
| `.state-card` (:413) | `box-shadow: var(--shadow-card)` |
| Header scroll state → new `.header-scrolled` (:475), used at `src/components/Header.tsx:38` | `box-shadow: var(--shadow-header)` |
| Gallery arrow chips → new `.overlay-btn` (:481), used at `src/components/Gallery.tsx:45,53` | `box-shadow: var(--shadow-card)` |

After fix:

```
$ grep -o 'var(--shadow-[a-z-]*)' dist/assets/*.css | sort | uniq -c
      2 var(--shadow-btn)          # .btn, .btn-inverse
      3 var(--shadow-card)         # .card, .state-card, .overlay-btn
      1 var(--shadow-card-hover)   # .card-hover
      1 var(--shadow-header)       # .header-scrolled
```

Why it matters visually: dark `--shadow-btn` is a **blue glow** under primary buttons (`rgb(37 99 235 / 0.7)`) — the signature of the bolder look; before the fix, dark-mode buttons were flat. `.btn-secondary`'s neutral `shadow-sm` is intentionally left inlined (no dark variant declared for it — borders carry its separation).

### 2. Eyebrow contrast failure (High) — found and fixed

Calculated, not guessed (`/tmp/opencode/contrast.mjs`, WCAG 2.1 relative luminance):

```
FAIL  accent on eyebrow pill over hero stop 0   #1d4ed8 on #a3bff5  3.62:1  (min 4.5)
PASS  accent on eyebrow pill over hero stop 1   #1d4ed8 on #c6d5f7  4.55:1  (min 4.5)
PASS  accent on eyebrow pill over hero stop 2   #1d4ed8 on #dcdde7  4.96:1  (min 4.5)
```

Stop 0 is `brand-100 #dbeafe`, the top of the light hero gradient — exactly where the pill sits, so this was a real AA failure on the landing page's first element, not a hypothetical pair.

Fix (`src/index.css:314`): the pill is now opaque — `bg-accent-solid text-on-accent` — so its text/background pair is a fixed `#ffffff on #1d4ed8 = 6.70:1` (light) / `#ffffff on #2563eb = 5.17:1` (dark), independent of whatever gradient or surface sits behind it. No other component used `border-accent/25`; `bg-accent/10` remains only where it was measured and passes (nav-active, state icons — see contrast table).

### 3. Layer order (Medium) — fixed

Component classes are emitted inside `@layer components` (verified: dist `.btn{` at offsets 10449 and 11619, both between `@layer components`@8376 and `@layer utilities`@22636). Utilities therefore override component classes at equal specificity — which is what `btn btn-lg`, `nav-link block py-2.5`, `btn-secondary px-3 py-2`, `min-h-11` on pagination etc. all rely on.

### 4. Button cascade order (Medium) — caught before it shipped

`.btn-lg` must come after both `.btn` and `.btn-secondary` (same layer, equal specificity) or the hero's `btn-secondary btn-lg` keeps `px-5 py-2.5` instead of `px-7 py-3.5`. The rule is now last in the button group with a comment saying so (`src/index.css:356`), and dist byte offsets confirm the order.

### 5. RTL back-arrow (Low) — fixed as part of the direction audit

`PropertyDetail` back-link now uses `BackIcon = lang === 'ar' ? ArrowRight : ArrowLeft` (`src/pages/PropertyDetail.tsx:18,30`). The already-direction-aware controls (`Pagination.tsx:21-23`, `Gallery.tsx:28-30`) and Home's new "view all" arrow (`src/pages/Home.tsx:15`) all follow one rule: **back/previous = right under RTL, left under LTR; forward/next = left under RTL, right under LTR.** Home's arrow previously (pre-refresh) always pointed left — that LTR bug is also fixed; RTL behaviour is unchanged.

---

## Tokens Used

Single source of truth: `@theme` in `src/index.css:24-104` (light) and the unlayered `.dark` re-declaration at `src/index.css:112-154`. Unlayered on purpose: `@theme` lands in `@layer theme`, and an unlayered rule wins over any layered rule at equal specificity — so this one block re-points every `bg-surface`, `text-ink`, `border-line` in the app. **No component carries a `dark:` utility; there are zero `dark:` usages in `src/`** (verified: `grep -c '\.dark ' dist` for descendant selectors = 0).

### Colour

| Token | Light | Dark | Purpose |
|---|---|---|---|
| `color-canvas` | `#f6f5f1` | `#0b0e14` | page background |
| `color-surface` | `#ffffff` | `#141922` | cards, footer, chips |
| `color-surface-2` | `#efece4` | `#1d2431` | recessed wells, image placeholders |
| `color-ink` | `#1c1917` | `#f2f4f8` | primary text |
| `color-ink-muted` | `#57534e` | `#b8bfcb` | secondary text, labels, nav idle |
| `color-ink-faint` | `#6b6560` | `#979eab` | captions, placeholders, footer meta |
| `color-line` | `#e4e1d7` | `#272e3b` | hairlines, card borders |
| `color-line-strong` | `#8b857a` | `#6b7488` | **input borders (≥3:1 required)** |
| `color-accent` | `#1d4ed8` | `#60a5fa` | links, prices, active states |
| `color-accent-hover` | `#1e40af` | `#93c5fd` | link/nav hover |
| `color-accent-solid` | `#1d4ed8` | `#2563eb` | filled buttons, eyebrow, active page, badges |
| `color-accent-solid-hover` | `#1e40af` | `#1d4ed8` | filled-button hover |
| `color-on-accent` | `#ffffff` | `#ffffff` | text on blue fills / CTA band |
| `color-focus` | `#2563eb` | `#60a5fa` | 2px focus outline |
| `color-danger-text` | `#b91c1c` | `#fca5a5` | field errors, banners |
| `color-danger-surface` | `#fef2f2` | `#2a1215` | error banner fill |
| `color-danger-border` | `#ef4444` | `#dc2626` | error banner border (≥3:1) |
| `color-success-text` | `#15803d` | `#86efac` | inline success, banner text |
| `color-success-surface` | `#f0fdf4` | `#0f2317` | success banner fill |
| `color-success-border` | `#16a34a` | `#22c55e` | success banner border (≥3:1) |

Raw identity palette (`brand-50…900`, `sand-50…700`, `src/index.css:30-42`) is **not** re-declared in `.dark`: it exists for gradients and anything that must look identical in both modes.

### Non-colour

| Token | Value | Purpose |
|---|---|---|
| `shadow-card` | light `0 1px 2px rgb(28 25 23/.05), 0 18px 32px -24px rgb(28 25 23/.35)` · dark `0 1px 2px rgb(0 0 0/.5), 0 20px 36px -26px rgb(0 0 0/.9)` | card elevation |
| `shadow-card-hover` | light `…/.06, 0 28px 48px -28px …/.45` · dark `…/.55, 0 30px 52px -30px rgb(0 0 0/1)` | lifted card |
| `shadow-btn` | light `0 1px 2px rgb(0 0 0/.18)` · dark `0 6px 16px -8px rgb(37 99 235/.7)` | **blue glow** under primary CTAs in dark |
| `shadow-header` | light `0 1px 0 rgb(28 25 23/.05), 0 10px 24px -18px …/.3` · dark `0 1px 0 rgb(255 255 255/.06), 0 12px 24px -18px rgb(0 0 0/.9)` | scrolled header (white hairline in dark) |
| `gradient-hero` | light `165deg brand-100 → brand-50 38% → sand-50 74% → canvas` · dark `165deg #0d1b33 → #0b1220 42% → canvas` | hero band (`src/index.css:82`, :146) |
| `gradient-cta` | light `135deg brand-600 → brand-800` · dark `brand-800 → brand-900` | mid-page CTA band |
| `glow-a/b` | blue + sand discs, `blur(72px)` pseudo-elements | hero depth, no images |
| `text-display`/`-lg` | `2.25rem` / `3.25rem` | `.display` (home h1) |
| `text-page`/`-lg` | `1.75rem` / `2.25rem` | `.page-title` (page h1s) |
| `text-lede`/`-lg` | `1.125rem` / `1.25rem` | `.lede` (intros) |
| `leading-display` / `leading-display-rtl` | `1.08` / `1.34` | headings — Arabic gets the looser value |
| `leading-body` / `leading-body-rtl` | `1.65` / `1.8` | body — `html[dir='rtl'] body` at `src/index.css:172` |
| `color-scheme` | `light` on `html` (:158) · `dark` on `.dark` (:113) | native scrollbars/controls/autofill follow the mode |

Spacing/radii stay on Tailwind's defaults (`--spacing`, `rounded-xl`/`rounded-lg`) — no parallel scale invented.

---

## Contrast results (WCAG 2.1 AA — calculated)

Calculator: `/tmp/opencode/contrast.mjs` (relative-luminance implementation; values transcribed from `src/index.css`). Full output:

```
$(node /tmp/opencode/contrast.mjs)
```

<details>
<summary><b>LIGHT mode — 42 pairs</b> (click to expand)</summary>

```
PASS  ink on canvas                                             #1c1917 on #f6f5f1  16.03:1  (min 4.5)
PASS  ink-muted on canvas                                       #57534e on #f6f5f1  6.99:1  (min 4.5)
PASS  ink-faint on canvas                                       #6b6560 on #f6f5f1  5.27:1  (min 4.5)
PASS  accent on canvas                                          #1d4ed8 on #f6f5f1  6.14:1  (min 4.5)
PASS  ink on surface                                            #1c1917 on #ffffff  17.49:1  (min 4.5)
PASS  ink-muted on surface                                      #57534e on #ffffff  7.63:1  (min 4.5)
PASS  ink-faint on surface                                      #6b6560 on #ffffff  5.74:1  (min 4.5)
PASS  accent on surface                                         #1d4ed8 on #ffffff  6.70:1  (min 4.5)
PASS  ink on surface2                                           #1c1917 on #efece4  14.81:1  (min 4.5)
PASS  ink-muted on surface2                                     #57534e on #efece4  6.46:1  (min 4.5)
PASS  ink-faint on surface2                                     #6b6560 on #efece4  4.87:1  (min 4.5)
PASS  accent on surface2                                        #1d4ed8 on #efece4  5.68:1  (min 4.5)
PASS  on-accent on accent-solid (btn)                           #ffffff on #1d4ed8  6.70:1  (min 4.5)
PASS  on-accent on accent-solid-hover                           #ffffff on #1e40af  8.72:1  (min 4.5)
PASS  on-accent on cta-band start                               #ffffff on #2563eb  5.17:1  (min 4.5)
PASS  on-accent on cta-band end                                 #ffffff on #1e40af  8.72:1  (min 4.5)
PASS  accent-hover on surface (link hover)                      #1e40af on #ffffff  8.72:1  (min 4.5)
PASS  ink on surface (btn-secondary)                            #1c1917 on #ffffff  17.49:1  (min 4.5)
PASS  danger-text on surface                                    #b91c1c on #ffffff  6.47:1  (min 4.5)
PASS  danger-text on danger-surface (banner)                    #b91c1c on #fef2f2  5.91:1  (min 4.5)
PASS  success-text on surface (inline)                          #15803d on #ffffff  5.02:1  (min 4.5)
PASS  success-text on success-surface (banner)                  #15803d on #f0fdf4  4.79:1  (min 4.5)
PASS  ink on hero stop 0 (h1/display)                           #1c1917 on #dbeafe  14.33:1  (min 4.5)
PASS  ink-muted on hero stop 0 (lede)                           #57534e on #dbeafe  6.25:1  (min 4.5)
PASS  on-accent on eyebrow pill (opaque) vs stop 0              #ffffff on #1d4ed8  6.70:1  (min 4.5)
PASS  ink on hero stop 1 (h1/display)                           #1c1917 on #eff6ff  16.07:1  (min 4.5)
PASS  ink-muted on hero stop 1 (lede)                           #57534e on #eff6ff  7.01:1  (min 4.5)
PASS  on-accent on eyebrow pill (opaque) vs stop 1              #ffffff on #1d4ed8  6.70:1  (min 4.5)
PASS  ink on hero stop 2 (h1/display)                           #1c1917 on #fafaf7  16.72:1  (min 4.5)
PASS  ink-muted on hero stop 2 (lede)                           #57534e on #fafaf7  7.30:1  (min 4.5)
PASS  on-accent on eyebrow pill (opaque) vs stop 2              #ffffff on #1d4ed8  6.70:1  (min 4.5)
PASS  [UI] focus ring vs canvas                                 #2563eb on #f6f5f1  4.74:1  (min 3)
PASS  [UI] focus ring vs surface                                #2563eb on #ffffff  5.17:1  (min 3)
PASS  [UI] focus ring vs surface-2                              #2563eb on #efece4  4.38:1  (min 3)
PASS  [UI] line-strong (input border) vs canvas                 #8b857a on #f6f5f1  3.36:1  (min 3)
PASS  [UI] line-strong (input border) vs surface                #8b857a on #ffffff  3.66:1  (min 3)
PASS  [UI] line-strong vs surface-2                             #8b857a on #efece4  3.10:1  (min 3)
PASS  [UI] danger-border vs danger-surface                      #ef4444 on #fef2f2  3.44:1  (min 3)
PASS  [UI] success-border vs success-surface                    #16a34a on #f0fdf4  3.15:1  (min 3)
PASS  accent on accent/10 over canvas (nav active, state icon)  #1d4ed8 on #d4d3db  4.51:1  (min 4.5)
PASS  accent on accent/10 over surface (nav active on card)     #1d4ed8 on #e6e7f7  5.47:1  (min 4.5)
PASS  ink-muted on header bg (canvas/80)                        #57534e on #f6f5f1  6.99:1  (min 4.5)
```

</details>

<details>
<summary><b>DARK mode — 41 pairs</b> (click to expand)</summary>

```
PASS  ink on canvas                                             #f2f4f8 on #0b0e14  17.54:1  (min 4.5)
PASS  ink-muted on canvas                                       #b8bfcb on #0b0e14  10.44:1  (min 4.5)
PASS  ink-faint on canvas                                       #979eab on #0b0e14  7.17:1  (min 4.5)
PASS  accent on canvas                                          #60a5fa on #0b0e14  7.60:1  (min 4.5)
PASS  ink on surface                                            #f2f4f8 on #141922  16.00:1  (min 4.5)
PASS  ink-muted on surface                                      #b8bfcb on #141922  9.52:1  (min 4.5)
PASS  ink-faint on surface                                      #979eab on #141922  6.54:1  (min 4.5)
PASS  accent on surface                                         #60a5fa on #141922  6.93:1  (min 4.5)
PASS  ink on surface2                                           #f2f4f8 on #1d2431  14.14:1  (min 4.5)
PASS  ink-muted on surface2                                     #b8bfcb on #1d2431  8.42:1  (min 4.5)
PASS  ink-faint on surface2                                     #979eab on #1d2431  5.78:1  (min 4.5)
PASS  accent on surface2                                        #60a5fa on #1d2431  6.12:1  (min 4.5)
PASS  on-accent on accent-solid (btn)                           #ffffff on #2563eb  5.17:1  (min 4.5)
PASS  on-accent on accent-solid-hover                           #ffffff on #1d4ed8  6.70:1  (min 4.5)
PASS  on-accent on cta-band start                               #ffffff on #1e40af  8.72:1  (min 4.5)
PASS  on-accent on cta-band end                                 #ffffff on #172554  14.69:1  (min 4.5)
PASS  accent-hover on surface (link hover)                      #93c5fd on #141922  9.77:1  (min 4.5)
PASS  ink on surface (btn-secondary)                            #f2f4f8 on #141922  16.00:1  (min 4.5)
PASS  danger-text on surface                                    #fca5a5 on #141922  9.28:1  (min 4.5)
PASS  danger-text on danger-surface (banner)                    #fca5a5 on #2a1215  9.25:1  (min 4.5)
PASS  success-text on surface (inline)                          #86efac on #141922  12.55:1  (min 4.5)
PASS  success-text on success-surface (banner)                  #86efac on #0f2317  11.75:1  (min 4.5)
PASS  ink on hero stop 0 (h1/display)                           #f2f4f8 on #0d1b33  15.61:1  (min 4.5)
PASS  ink-muted on hero stop 0 (lede)                           #b8bfcb on #0d1b33  9.29:1  (min 4.5)
PASS  on-accent on eyebrow pill (opaque) vs stop 0              #ffffff on #2563eb  5.17:1  (min 4.5)
PASS  ink on hero stop 1 (h1/display)                           #f2f4f8 on #0b1220  17.00:1  (min 4.5)
PASS  ink-muted on hero stop 1 (lede)                           #b8bfcb on #0b1220  10.12:1  (min 4.5)
PASS  on-accent on eyebrow pill (opaque) vs stop 1              #ffffff on #2563eb  5.17:1  (min 4.5)
PASS  ink on hero stop 2 (h1/display)                           #f2f4f8 on #0b0e14  17.54:1  (min 4.5)
PASS  ink-muted on hero stop 2 (lede)                           #b8bfcb on #0b0e14  10.44:1  (min 4.5)
PASS  on-accent on eyebrow pill (opaque) vs stop 2              #ffffff on #2563eb  5.17:1  (min 4.5)
PASS  [UI] focus ring vs canvas                                 #60a5fa on #0b0e14  7.60:1  (min 3)
PASS  [UI] focus ring vs surface                                #60a5fa on #141922  6.93:1  (min 3)
PASS  [UI] focus ring vs surface-2                              #60a5fa on #1d2431  6.12:1  (min 3)
PASS  [UI] line-strong (input border) vs canvas                 #6b7488 on #0b0e14  4.12:1  (min 3)
PASS  [UI] line-strong (input border) vs surface                #6b7488 on #141922  3.76:1  (min 3)
PASS  [UI] line-strong vs surface-2                             #6b7488 on #1d2431  3.32:1  (min 3)
PASS  [UI] danger-border vs danger-surface                      #dc2626 on #2a1215  3.64:1  (min 3)
PASS  [UI] success-border vs success-surface                    #22c55e on #0f2317  7.24:1  (min 3)
PASS  accent on accent/10 over canvas (nav active, state icon)  #60a5fa on #040b1a  7.73:1  (min 4.5)
PASS  accent on accent/10 over surface (nav active on card)     #60a5fa on #050c1c  7.68:1  (min 4.5)
```

</details>

```
ALL PAIRS PASS        # final run, after the eyebrow fix
```

Tightest margins (worth re-testing first if any token moves): light `line-strong vs surface-2` **3.10:1** (min 3), light `accent/10 over canvas` **4.51:1** (min 4.5), light `success on success-surface` **4.79:1** (min 4.5).

---

## Dark-mode variant mechanism

| Decision | Detail |
|---|---|
| Class-based | `@custom-variant dark (&:where(.dark, .dark *));` at `src/index.css:10` — Tailwind v4's default `dark:` is `prefers-color-scheme`-bound; re-registering against the class stops a future `dark:` utility from disagreeing with the user's explicit choice. **Currently zero `dark:` usages** — all flipping happens through token re-declaration, which is the mechanism, not the variant. |
| One block, not scattered | `.dark` (`src/index.css:112-154`) re-declares every semantic token. A component that says `bg-surface` follows the theme with no twin class. |
| `color-scheme` | `light` on `html` (:158), `dark` on `.dark` (:113) — native scrollbars, form controls, autofill follow. |
| No flash | `src/lib/theme.ts` reads `localStorage['randestate.theme']` → else `prefers-color-scheme`, and applies the class at **module load**; `src/main.tsx:5` imports it before `./App` — the same pre-mount window i18n uses for `lang`/`dir`. First visit follows the OS; the stored choice then wins; there is **no live listener** after the user chooses (deliberate — see "left alone"). |
| Toggle | Sun/Moon icon button in the Header's always-visible control row (`src/components/Header.tsx:79-91`): `aria-label` = `t('theme.label')` (state name: "الوضع الداكن" / "Dark mode") + `aria-pressed={theme === 'dark'}`. State label + `aria-pressed` (rather than an action label) avoids the "Dark mode, pressed" contradiction; icon shows the *target* state (moon in light, sun in dark). Icon-only, so no `lang="ar"` handling is needed on the glyph. |
| Storage | `randestate.theme` in `localStorage`, written in `setTheme` with a try/catch (private mode must not crash). Store is `useSyncExternalStore` + a `Set` of subscribers — mirrors `lib/i18n.tsx`, no Context, no dependency. |
| Mobile chrome | `<meta name="theme-color">` = `#f6f5f1` at rest (`index.html:7`), updated by `theme.ts` from the **`--color-canvas` token** (not a hard-coded hex) — light and dark both read the token after the class toggle. |

### State model (theme control)

- **Default (light):** Moon icon, `aria-pressed=false`
- **Hover:** `hover:bg-accent/10 hover:text-accent-hover` (`.icon-btn`)
- **Focus:** 2px `--color-focus` outline, 2px offset (`:focus-visible`, `src/index.css:177`)
- **Pressed (dark):** Sun icon, `aria-pressed=true`, whole document themed
- **Disabled / loading / error / empty:** n/a — the control has no async work; failure mode is storage-unavailable (theme still applies for the session) and no-theme-match (falls back to light)

---

## Component library (what ships in `src/index.css` `@layer components`)

| Class | Anatomy | Key states |
|---|---|---|
| `.display` / `.page-title` / `.section-title` / `.heading-3` | type ramp, `--leading-display` (+ RTL override :299, LTR `letter-spacing: tight` :292) | — |
| `.lede` | `text-lede` → `lede-lg` at 48rem, `ink-muted`, RTL leading :306 | — |
| `.eyebrow` | opaque accent pill, `xs/semibold` | contrast-safe over any bg (Finding 2) |
| `.card` + `.card-hover` | surface + `border-line` + `rounded-xl` + `var(--shadow-card)`, 180ms lift | hover / focus-within → `-translate-y-1` + `shadow-card-hover` |
| `.btn` / `.btn-secondary` / `.btn-inverse` / `.btn-lg` | primary (accent fill) / outlined / on-blue / large | hover (colour), `active:translate-y-px`, `disabled` (opacity + `not-allowed`), focus-visible ring |
| `.nav-link` + `.nav-link-active` | quiet nav item; active = `accent/10` + accent text | hover, active-route (`.nav-link-active`), focus-visible |
| `.icon-btn` | `p-2.5` + 24px icon = **44×44** | hover, focus-visible |
| `.input` / `.label` / `.field-error` / `.field-success` | bordered field, muted label, danger/success messages | `focus:border-focus` + `ring-focus/25`, `disabled:opacity-60`, `:invalid` wiring done in `LeadForm.tsx:69-91` (aria-invalid/aria-describedby untouched) |
| `.banner-error` / `.banner-success` | danger/success banner; success carries `role="status"` + programmatic focus (`LeadForm.tsx:105-123`) | — |
| `.range-group` + `legend` | fieldset wells for price/size ranges (`PropertyRequest.tsx:138,163`) | — |
| `.state-card` / `.state-icon` / `.state-title` / `.state-text` | empty/error/loading blocks (Home, Listings, PropertyDetail 404) | error cards keep `role="alert"` |
| `.hero` (+`::before`/`::after` glows) / `.cta-band` | gradient bands; `.cta-band :focus-visible` switches to `--color-on-accent` (:184) | — |
| `.link-arrow` | inline "view all" + direction-aware arrow | hover, focus-visible |
| `.header-scrolled` / `.overlay-btn` | token-reading shadows (Finding 1) | — |

**Fixed utility coverage:** `:focus-visible` outline for *everything* (`src/index.css:177`), `scroll-padding-top: 5rem` (:160, keeps focused controls clear of the sticky header), reduced-motion kill-switch (:216), colour-only 150ms transitions gated behind `prefers-reduced-motion: no-preference` (:203).

---

## Responsive behavior

- **Mobile (<640px):** header keeps `min-h-16 min-w-0` so the full Arabic company name wraps instead of overflowing (`Header.tsx:43`); nav collapses behind the hamburger but **language + theme toggles stay outside the menu, always visible**; hero stacks with `flex-wrap` CTAs; grids are 1-up; CTA band cards stack.
- **Tablet (640–1024px):** 2-up property grids (`sm:grid-cols-2`), 2-col filter grid, CTA band splits at `md:grid-cols-2` with a logical start-border divider (`md:border-s md:ps-8`, RTL-safe).
- **Desktop (>1024px):** 3-up grids, 4-col filter grid (search spans 2), detail page becomes `grid-cols-[1fr_360px]` with sticky contact card (`lg:sticky lg:top-24`), desktop nav in the header row.
- **Type:** `.display`/`.page-title`/`.section-title`/`.lede` step up at `48rem` via a media query inside `@layer components` (utilities never touch their font-size).
- **Zoom 200% / long content:** no fixed heights anywhere in the header or cards (`min-h`, not `h`); `line-clamp-1` only on card titles.

---

## Accessibility checklist

- [x] **Focus visible** — `outline: 2px solid var(--color-focus); outline-offset: 2px` on `:focus-visible` (`src/index.css:177`); white override on the blue CTA band (:184). Ratios: light 4.38–5.17:1, dark 6.12–7.60:1 (all ≥3:1, WCAG 2.4.11/1.4.11).
- [x] **Contrast** — 83 computed pairs, both modes: **all pass** (tables above). Alpha blends (`accent/10`, `canvas/80`, hero gradient stops) are pre-composited, not guessed.
- [x] **Motion** — `prefers-reduced-motion: reduce` sets `transition-duration/animation-duration: .01ms` and `scroll-behavior: auto` (`src/index.css:216`); colour transitions only exist under `no-preference` (:203).
- [x] **Colour not sole indicator** — active nav = fill *and* weight; error/success = text colour *and* icon/banner treatment (`state-icon`); active page number = fill + `aria-current="page"`; theme toggle = icon change + `aria-pressed`.
- [x] **Touch targets ≥44×44** — `.icon-btn` `p-2.5`+24px = 44px; `.overlay-btn` `p-3`+20px = 44px; language button `min-h-11`; pagination `min-h-11` (was ~36px).
- [x] **Heading/landmark structure preserved** — h1 per page (incl. the previously noted `sr-only` h1 on detail), `header`/`nav`/`main`/`footer`, `aria-label` on both navs, skip link intact (`App.tsx:80-91`, restyled to tokens only).
- [x] **RTL** — no hard-coded `left/right` colour or direction classes introduced; arrows direction-aware (Finding 5); `.num`/`input` LTR isolate untouched (`src/index.css:189`); `html[dir='rtl']` leading rules kept.
- [x] **Strings** — every new user-facing string goes through `t()`; `theme.label` exists in **both** languages (131 keys each, parity PASS).

**Not verified (no browser):** actual focus-ring rendering over the hero gradient, screen-reader announcement of the toggle, wrap behaviour of the Arabic company name at 320px, and every visual judgement in this document.

---

## Verification

All commands run from `randestate/frontend/`:

```
$ npx tsc --noEmit
tsc: CLEAN (exit 0)

$ npm run build
dist/index.html                   0.76 kB │ gzip:   0.48 kB
dist/assets/index-CGSUCYWy.css   37.92 kB │ gzip:   7.10 kB
dist/assets/index-CwvldAgN.js   357.06 kB │ gzip: 108.25 kB
✓ built in 466ms

$ grep -rnP "[\x{0600}-\x{06FF}]" src --include='*.tsx' --include='*.ts' \
    | grep -v 'src/lib/i18n.tsx' | grep -v name_ar
(no output — no Arabic literals outside the i18n table)

$ <i18n parity script: keys per language>
ar keys: 131 en keys: 131
only in ar: []
only in en: []
PARITY: PASS

$ grep -rnE '(stone|sand|zinc|slate|gray|neutral|emerald|amber|white|black)-[0-9]+|#[0-9a-fA-F]{3,8}' \
    src --include='*.tsx' | grep -v 'border-on-accent'
(no output — no raw palette/hex in components; tokens only)

$ node /tmp/opencode/contrast.mjs
ALL PAIRS PASS

$ grep -o 'var(--shadow-[a-z-]*)' dist/assets/*.css | sort | uniq -c
      2 var(--shadow-btn)
      3 var(--shadow-card)
      1 var(--shadow-card-hover)
      1 var(--shadow-header)
```

**CSS budget:** baseline `27.37 kB / 5.71 kB gzip` → now `37.92 kB / 7.10 kB gzip` (**+10.55 raw, +1.39 gzip**) for the token system, `.dark` block, component classes, gradients and motion rules. **JS:** `353.91 / 107.10` → `357.06 / 108.25` (**+3.15 raw, +1.15 gzip**) = `lib/theme.ts` + `Sun`/`Moon`/`SearchX`/`TriangleAlert`/`Compass` icons.

---

## Files changed

| File | Change |
|---|---|
| `src/index.css` | Full design system: `@custom-variant dark` (:10), `@theme` tokens (:24-104), `.dark` re-declaration (:112-154), base/focus/RTL/motion (:156-225), 44 component classes (:227-480) |
| `src/lib/theme.ts` | **New** — theme store, module-load class application, `useSyncExternalStore` hook, `theme-color` update |
| `src/main.tsx:5` | Imports `./lib/theme` before `./App` (pre-mount) |
| `index.html:7` | `theme-color` → `#f6f5f1` (canvas) |
| `src/lib/i18n.tsx:28,209` | `theme.label` added to both languages |
| `src/components/Header.tsx` | Glass header (`bg-canvas/80 backdrop-blur-md`), scroll state via `.header-scrolled`, theme toggle (:79-91), `.nav-link`/`.icon-btn`, `min-h-16 min-w-0` preserved |
| `src/pages/Home.tsx` | Hero band, eyebrow, `.display` h1, 3-CTA row, direction-aware view-all (:15), `.state-card` loading/error/empty, CTA band (:92) |
| `src/components/PropertyCard.tsx` | `.card.card-hover`, semantic colours, price → `text-accent`, badge → `accent-solid/on-accent` |
| `src/components/Footer.tsx` | `bg-surface` (dark-safe), token text/hover colours, `.field-success` |
| `src/components/Gallery.tsx` | `.overlay-btn` chips (dark-safe icon colour), `surface-2` wells, `accent-solid` active thumb |
| `src/components/Pagination.tsx` | Token colours, `min-h-11` targets |
| `src/components/LeadForm.tsx` | `.banner-error` / `.banner-success` replace hard-coded red/green |
| `src/pages/Listings.tsx` | `.page-title`, `.banner-error`, `.state-card` out-of-range/no-results, token live-region text |
| `src/pages/PropertyDetail.tsx` | Direction-aware back icon (:17), `.state-card` error, `.heading-3` sections, token sidebar |
| `src/pages/Contact.tsx` / `Entrust.tsx` / `PropertyRequest.tsx` | `.page-title` + `.lede` intro; `.range-group` fieldsets |
| `src/App.tsx` | `.page-title` error/404, skip link → `accent-solid/on-accent` (:86) |
| `src/components/FilterBar.tsx` | **Not edited** — already used `.card`/`.input`/`.btn`, which are token-driven |

---

## Deliberately left alone

- **No live OS-theme listener** after the user has chosen — `prefers-color-scheme` is read once (`theme.ts:31`); the stored choice is authoritative. Adding a listener without a tri-state (follow-OS / force-light / force-dark) would let the OS override a deliberate choice.
- **No reset button in the Listings empty state** — the FilterBar with its reset sits directly above it; a second reset would be redundant behaviour, and the task allowed copy-only changes here.
- **No `scroll-behavior: smooth`** — kept off so `RouteFocus`'s `scrollTo(0,0)` and reduced-motion behaviour stay deterministic.
- **`btn-secondary`'s `shadow-sm` stays inlined** — no dark variant of that neutral shadow was designed; borders carry separation in both modes.
- **No `dark:` utilities anywhere** — documented as the mechanism, not an oversight (see variant table).
- **No new dependencies, no backend/query/routing/form-submit changes** — `lib/api.ts`, `lib/queries.ts`, `useLeadSubmit`, filter/pagination logic untouched.
- **RTL direction of the pre-existing gallery/pagination chevrons** — preserved exactly; only the wrong-direction back-link (Finding 5) changed.
- **Brand palette (`brand-*`, `sand-*`)** — kept un-themed for gradients and identity consistency.
- **No Figma files exist for this project** — redlines are the token tables and class anatomy above.

## Handoff notes for `frontend-engineer`

1. **Browser verification is the whole remaining job** (see `audits/2026-10-07-handoff-ux-designer-to-frontend-engineer.md`): visual pass in both modes, keyboard pass, RTL pass, and the flash-window check on a throttled network.
2. Style from **semantic tokens only** — if you find yourself writing `bg-stone-`/`#hex` in a component, the token you need is missing; add it to `@theme` (light) **and** `.dark` (dark) in `src/index.css` instead.
3. **Never `@apply` a `shadow-*` token** — it inlines the light value and silently kills dark mode (Finding 1). Use `box-shadow: var(--shadow-x)` or one of the existing classes (`.card`, `.header-scrolled`, `.overlay-btn`).
4. New component classes go in `@layer components` **after** any class they must beat inside that layer (the `.btn-lg` lesson, Finding 4); utilities always win over components.
5. New user-facing strings: add to **both** `ar` and `en` in `src/lib/i18n.tsx` or `tsc` fails on `Record<StringKey, string>`.
6. New direction-sensitive icon: `lang === 'ar' ? BackwardIcon : ForwardIcon` — one rule, used in four places now.
7. Icons: `lucide-react` only (already a dependency); `Sun`, `Moon`, `SearchX`, `TriangleAlert`, `Compass`, `BadgeCheck`, `LandPlot`, `Sparkles`, `Inbox`, `CircleAlert` are all available.
