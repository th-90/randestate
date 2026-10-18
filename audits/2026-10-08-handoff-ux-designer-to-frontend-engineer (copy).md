# Handoff — UX/Design → frontend-engineer

**Task:** Full design spec for the Filament admin chrome (sidebar, EN/AR toggle, RTL/LTR, WCAG AA, brand cohesion) — spec-only, owner asked for decisions and exact values, no implementation.
**State:** `done` (as a spec) — no implementation was in scope; the build itself is yours.

## Changed

| File | Change |
|---|---|
| `audits/2026-10-08-ux-designer-admin-sidebar-spec.md` | **New** — the entire deliverable: findings table, token tables (light+dark), sidebar + toggle component specs, RTL rules, primary palette recommendation, EN/AR copy deck, delivery mechanism, risks |

**No PHP, CSS, Blade, or config file was edited.** `randestate/backend` and `randestate/frontend` are byte-identical to how I found them — everything I read is listed under Verified, not Changed.

## Verified

All numbers below were produced by running these, in `randestate/backend`, with Filament's own WCAG implementation (`Color::calculateContrastRatio`, `WCAG_AA_TEXT = 4.5`):

```
$ php artisan tinker --execute='bootCurrentPanel(); print runtime primary + shipped button map'
runtime primary-600 = #4b79e3 ; white on it = 4.05
DARK primary btn as shipped: #4b79e3 / #ffffff = 4.05        ← WCAG AA failure (finding 1)
LIGHT primary btn as shipped: #7facff / #16264b = 7.03
current sidebar default (lg, transparent over gray-50) = #fafafa vs #fafafa -> 1  ← finding 3
logo ink #0d91d7 on white topbar = 3.43 | on #18181b = 5.51
Filament WCAG_AA_TEXT = 4.5

$ php artisan tinker --execute='register recommended 11-shade primary ramp; run ButtonComponent::getColorMap'
map: bg=600 text=50 hoverBg=500 hoverText=50 | darkBg=600 darkText=50 darkHoverBg=500 darkHoverText=50
LIGHT btn #1d4ed8 / #eff6ff = 6.25    DARK btn #1d4ed8 / #eff6ff = 6.25
LIGHT hov #2563eb / #eff6ff = 4.78    DARK hov #2563eb / #eff6ff = 4.78

$ php artisan tinker --execute='sidebar/toggle/boundary pairs'
icon gray-400 #9f9fa9 on #ffffff = 2.58 (needs 3.0)          ← finding 5
ACTIVE default bg gray-100 #f4f4f5 vs white = 1.1            ← finding 4
border #8b857a vs white = 3.61 | vs canvas #f6f5f1 = 3.32    ← the boundary that replaces "invisible sidebar"
dark pill #2563eb vs #1d2431 = 3.2 | white on #2563eb = 5.18
toggle: light 7.11/6.79/5.18·4.76 — dark 7.67/5.18/7.52·8.09  (all ≥ AA / ≥3:1)

$ node -e 'byte positions of @layer markers + .fi-sidebar{ in public/css/filament/filament/app.css'
properties@66 theme@1242 base@3708 components@7666 utilities@622545
.fi-sidebar{ at 587162  → inside @layer components (7666→622545)
   ⇒ unlayered CSS injected at STYLES_AFTER wins with no !important (Cascade 5)

$ grep -n "focus-visible" vendor/filament/filament/resources/css/components/sidebar.css
36,195,256 — background-color only, no ring anywhere         ← finding 2
```

Selector citations (every `file:line` in the spec) were read from source, not recalled — e.g. `sidebar.css:62`, `sidebar.css:154`, `topbar.blade.php:273`, `PanelsRenderHook.php:37`, `base.blade.php:15-16,70,97`, `logo.blade.php:7`, `HasSidebar.php:11,15`, `HasTopbar.php:11`, `config/app.php:81`, `SetApiLocaleFromAcceptLanguage.php:30`.

## Not done / do not redo

**Deliberately not done:**
- **No rendering verification.** No browser and no AT were available. Every contrast value is a computation against hex pairs; the 320px topbar budget is arithmetic, not a screenshot. Spec §8 risk 1 names the exact smoke tests.
- **No implementation.** The inline-`<style>` view, the `renderHook(STYLES_AFTER)` registration, the sidebar/token overrides, and the toggle markup are *specified*, not written — they are frontend-engineer's build.
- **Session locale + locale route not designed beyond the contract** (GET-or-POST, session key, redirect-back, `App::setLocale` before render). That is backend-engineer's; the spec only pins that `dir` cannot flip until it exists (spec §4, Sequencing).
- **Translation files not created** — `lang/en.json` doesn't exist yet and app strings are still hardcoded. Copy deck (EN + AR) is in spec §6 for whoever writes them.
- **Logo asset not cropped.** `public/logo.png` is 256×256 with ~90 % transparent padding (ink bbox 226×110). I chose `brandLogoHeight: 3rem` instead of editing the PNG; cropping is optional polish.
- **Primary ramp not registered** — recommendation only (spec §5); it changes *every* primary surface, so it ships with a visual-regression pass.
- **`ar` default locale not decided** — product owner call (spec §8 risk 3).

**Do not redo:**
- **Don't re-derive the contrast numbers** — the spec's §1.2 tables are the acceptance table; re-running the tinker snippets in §9 reproduces them.
- **Don't "fix" the sidebar fill delta.** White sidebar + `#f6f5f1` canvas + `#8b857a` hairline is deliberate. A darker sidebar (greige `#e7e5db`) was measured and **rejected**: it drops the default group label to 3.82, icons to 2.05, logo to 2.75 — all failing. If the sidebar still "reads flat", the fix is the hairline, not a darker fill.
- **Don't fight `lg:bg-transparent` with specificity hacks** — `sidebar.css:62` is inside `@layer components`; a plain unlayered rule after the theme CSS wins. No `!important`.
- **Don't move the toggle into the sidebar or user menu** — the theme switcher's burial in the user menu (`user-menu.blade.php:122-126`) is the pattern *not* to copy; `GLOBAL_SEARCH_AFTER` is the placement (spec §3.1).
- **Don't add a `dark:`-variant or JS theme logic** — Filament's `.dark` class on `<html>` already exists; tokens flip on `.dark`, same as the site (`frontend/src/index.css:8`).

**Open questions for frontend-engineer:**
1. Link + `aria-current` or button + `aria-pressed` for the toggle? Needs backend's route decision first (spec §3.2).
2. Where do the EN/AR strings land — `lang/en.json`/`lang/ar.json` (flat, like the site) or Laravel's `lang/{en,ar}/…` files? Whichever you pick, say so in your own handoff so backend doesn't duplicate keys.
3. Do you want the `::after` 44px hit-area extension on nav items behind `@media (pointer: coarse)` only, or unconditionally? (spec §2.5)

## Evidence

- Spec file (all citations live inline there): `audits/2026-10-08-ux-designer-admin-sidebar-spec.md` §9 "Evidence" holds the verbatim command outputs quoted above.
- Palette source of truth read from `randestate/frontend/src/index.css:24-62,112-131`.
- Filament version facts (hooks, layers, sidebar/topbar selectors, panel defaults) read from `randestate/backend/vendor/filament/**` at the paths cited in the spec.
- Nothing was inferred without a citation; anything I could not cite is in spec §8 "Risks" rather than stated as fact.
