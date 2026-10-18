# Handoff — Product & Design (ux-designer) → Build (frontend-engineer)

**Task:** Design-spec the ModernAdmin-template restyle of the Filament v5 admin dashboard (tokens, per-component CSS, sidebar call, EN/AR, do-not-touch) so it can be implemented without a browser — per `assistant` request, 2026-10-08.
**State:** `done` (spec complete, zero product files edited)

## Changed

| File | Change |
|---|---|
| `randestate/audits/2026-10-08-ux-designer-dashboard-restyle-spec.md` | Created — the deliverable. 7 sections: findings table (worst first), token tables with measured ratios, per-component CSS/PHP specs with exact selectors/files, sidebar-navy justification, EN/AR, do-not-touch, verification + browser-dependent unknowns. |

No PHP, CSS, or Blade file was touched — this task was spec-only. All implementation files below are listed in the spec's §2.6 file checklist and are **yours to edit next**.

## Verified

Every contrast number in the spec comes from Filament's own calculator (tinker), not opinion; alpha composites blended in Python sRGB first, then fed to the same calculator:

```
$ php artisan tinker --execute 'use Filament\Support\Colors\Color; printf("%.2f\n", Color::calculateContrastRatio("#64748b", "#f8fafc"));'
4.52
```

(Same method produced the full §1.6 tables — e.g. `#dadce0`/`#051831` = 13.80, `#2563eb`/`#051831` = 3.62, `#ffffff`/`#2563eb` = 5.18, `#f59e0b`/`#fef3c7` = 1.91, `#8b857a`/`#ffffff` = 3.61. `Color::WCAG_AA_TEXT = 4.5` confirmed at `vendor/filament/support/src/Colors/Color.php:15`.)

Selectors were read from the **compiled** bundle, not guessed:

```
$ grep -o '\.fi-ta-header-cell[^{]*' backend/public/css/filament/filament/app.css | head -3
$ grep -o '\.fi-body{--topbar-height[^}]*' backend/public/css/filament/filament/app.css
.fi-body{--topbar-height:4rem
```

Also grep-verified: `AdminDashboardTest.php:38-48` contains only `assertSee` on copy strings (no class/gradient assertions); `vendor/nesbot/carbon/src/Carbon/Lang/ar.php` exists (date line still rejected on UX grounds, not i18n); test lines printed and quoted in spec §4.

**Not run (no browser / no AT available):** visual matrix, keyboard pass, actual composite rendering of the gradient — these are enumerated in spec §6 and the unknowns in §7.

## Not done / do not redo

**Deliberately not done:**
- **Full-height/fixed sidebar surgery** — template is `.sidebar` fixed + `.header` offset (`TPL:1476,2436`), Filament is topbar-over-sidebar z-order + `--topbar-height`-derived offsets. Blind restructure risks desktop + drawer for a difference users don't name. Navy is colours-only (spec §3).
- **Roboto** — no new webfont dependency (task constraint). System stack stays.
- **Template's own status colours** (`#f59e0b`/`#22c55e`/`#ef4444` on `*-light`) — all fail AA (1.91/2.06/3.12); rejected in favour of palette-700-on-50 pairs (spec §1.4).
- **Template sidebar active tint** `rgba(26,102,196,.25)` (1.28 ✗) and group shade `.4` (3.99 ✗) — rejected, solid `#2563eb` + `.60` group adopted instead (§1.5).
- **Info stat tint** — Filament info palette is blue ≈ primary ramp; two blues side by side is noise.
- **Split welcome greeting + date/time line** — would break `AdminDashboardTest.php:38` for no gain; band keeps 3-line anatomy (§4).
- **Badges, buttons, search, user menu, modals, toasts, empty state, stacked cell labels, sidebar width, lang files, `admin-num`, grid columns** — full list in spec §5, each with a reason.

**Do not redo:**
- Don't re-measure contrast — the ratios are computed and quoted; re-running `Color::calculateContrastRatio` is only a spot-check after render (spec §6), because offline-blended composites are the one thing a render could disprove (§7.5).
- Don't chase the warm `#8b857a` hairline failing "aesthetic" review — it passes 3:1 on *both* sides (5.21 navy / 3.28 canvas / 3.61 white) by prior-audited design; if it *looks* dirty on cool canvas, the sanctioned alternative is dropping the light-mode border (navy/canvas = 17.06), documented as a `prior` amendment, not a silent tweak (§7.4).
- Don't "fix" the 1.22:1 sidebar hover fill — hover is not the sole state cue (focus ring + `aria-current` pill carry it; precedent: prior spec accepted 1.19).
- Don't add `!important` or `@layer` wrappers — every spec rule is unlayered **on purpose** (that's the file's premise, `admin-chrome.blade.php:2-3`; Filament CSS is layered, unlayered wins regardless of specificity — this is how the spec beats `sm:first-of-type:ps-6` etc.).

**Open questions for frontend-engineer:**
- Nine items in spec §7 — most consequential: (1) icon-tile `row-reverse` alignment with six label lengths EN/AR, (2) 60px `--topbar-height` sync across all 7 consumers (same-element override, expected safe — confirm no 4px gap), (6) th↔td first/last-column alignment after zeroing cell insets.
- If any selector in §2 fails to match in devtools: stop and re-report — all were read from `app.css` / vendor sources; a miss means a version skew, not a typo to patch around.

## Evidence

- Spec file: `randestate/audits/2026-10-08-ux-designer-dashboard-restyle-spec.md` (every finding carries `file:line` or template `TPL:`/`TPLH:` line citations).
- Prior spec amended, not contradicted: `randestate/audits/2026-10-08-ux-designer-admin-sidebar-spec.md` (canvas/sidebar amendments explained in spec §1.1, §3).
- Template sources (cached, stable): CSS `tool_11b6ef21a001knCZvO12DbftHJ`, HTML `tool_11b6c7497001YA7d4lWvgIrKQ5`.
- In-repo ground truth: `backend/public/css/filament/filament/app.css` (compiled selectors), `backend/resources/views/filament/panels/admin-chrome.blade.php` (target stylesheet), `backend/app/Filament/Widgets/{DashboardStats,welcome-band}.php`, `backend/tests/Feature/AdminDashboardTest.php:38-48`.
