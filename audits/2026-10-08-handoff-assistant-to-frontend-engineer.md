# Handoff — assistant → frontend-engineer

**Task:** Pin the admin shell so navbar/sidebar never move when the language is toggled, and restyle the dashboard to the BootstrapMade ModernAdmin template (two user directives, same session).
**State:** `done` — code complete, all suites green; only browser-visual verification remains and no browser exists in this environment.

## Changed

| File | Change |
|---|---|
| `backend/lang/vendor/filament-panels/ar/layout.php:1` | **New.** Namespace override pinning `'direction' => 'ltr'` for the Arabic panel locale. Merge order verified in `FileLoader::loadNamespaceOverrides` (`vendor/laravel/framework/src/Illuminate/Translation/FileLoader.php:107-120`): `array_replace_recursive($lines, $override)` — our key wins, vendor `ar/layout.php`'s `actions.*` labels survive. |
| `backend/resources/views/filament/panels/admin-chrome.blade.php` | Full restyle per `audits/2026-10-08-ux-designer-dashboard-restyle-spec.md`: §2.0 token block (cool canvas `#f0f4f9`, navy sidebar `#051831`, card/table/topbar/sidebar-scoped tokens; deleted `--admin-label`/`--admin-group`), §2.1 sidebar re-points + drawer logo invert, §2.2 60px topbar seam + page heading, §2.3 welcome-card CSS, §2.4 stat-card CSS + tints, §2.5 table CSS. Also eyebrow rule rescoped `html[dir="rtl"]` → `html[lang="ar"]` (dir no longer flips). |
| `backend/resources/views/filament/widgets/welcome-band.blade.php:1` | Markup rewrite: inline-styled solid gradient → `admin-band` class trio (eyebrow/name/tagline). Copy keys unchanged. |
| `backend/app/Filament/Widgets/DashboardStats.php:36-85` | `->extraAttributes(['class' => 'admin-stat-tint-*'])` × 6 (primary/warning/success/danger/primary/success). |
| `backend/tests/Feature/AdminLocaleTest.php:40-57` | Arabic test renamed and re-asserted: `dir="ltr"` persists + `assertDontSee('dir="rtl"')` + Arabic strings still render. Docblock updated. |

## Verified

```
$ php artisan test --compact
{"result":"passed","tests":105,"passed":105,"assertions":358}

$ vendor/bin/pint --dirty --format agent
{"result":"passed"}

$ php artisan view:clear && php artisan test tests/Feature/AdminDashboardTest.php tests/Feature/AdminLocaleTest.php --compact
{"result":"passed","tests":6,"passed":6,"assertions":27}

$ grep -n 'f6f5f1\|--admin-label\|--admin-group' backend/resources/views/filament/panels/admin-chrome.blade.php
CLEAN   (stale warm-canvas + pre-navy tokens gone)

$ php artisan tinker --execute 'use Filament\Support\Colors\Color; printf("%.2f\n", Color::calculateContrastRatio("#64748b", "#f8fafc")); printf("%.2f\n", Color::calculateContrastRatio("#ffffff", "#2563eb"));'
4.52   (spec §1.6 expects 4.52)
5.18   (spec §1.6 expects 5.18)

$ grep -rPn '[\x{0600}-\x{06FF}]' backend/app --include='*.php'
CLEAN   (Latin-only invariant in app/ preserved — new CSS/PHP carries no Arabic)

$ selector existence check against backend/public/css/filament/filament/app.css
12/12 OK (fi-header-heading, fi-logo, fi-ta-ctn, fi-ta-header-heading,
fi-ta-header-cell, fi-ta-row, fi-ta-text, fi-ta-actions,
fi-wi-stats-overview-stat-label-ctn, -value, -description, fi-topbar)

$ sed -n '20,24p' vendor/filament/widgets/resources/views/stats-overview-widget/stat.blade.php
$getExtraAttributeBag()->class(['fi-wi-stats-overview-stat'])
(confirms the tint classes land on the stat root — tints cannot silently no-op)
```

What could **not** be verified: anything requiring a render. No browser, no AT in this environment — every visual claim rests on the spec's offline contrast math and selector provenance, not on seeing pixels.

## Not done / do not redo

**Deliberately not done:**
- **Browser-visual matrix** — spec §6/§7 of `audits/2026-10-08-ux-designer-dashboard-restyle-spec.md`: light×dark × EN×AR at 360/768/1280/1600 + 200 % zoom, and the 9 flagged unknowns (icon-tile alignment at 1-col mobile, 60px topbar offset sync, focus-ring taste on navy, warm hairline on cool canvas, gradient-corner blend, th↔td edge alignment, stat grid columns, touch hover, `box-shadow:none` no-op). Needs a human with a browser.
- **Roboto / template fonts** — rejected in spec §1.3 (no new webfont dependency).
- **Template status colours and active tint** — rejected in spec §1.5 (measured 1.91/2.06/3.12/1.28, all fail AA). Do not "fix" them toward the template.
- **Sidebar width, fixed-layout surgery, sidebar 280px** — rejected in spec §3 (topbar-over-sidebar z-order unverifiable blind).
- **Public React site document-dir flip** — `frontend/src/lib/i18n.tsx:393` still sets `document.documentElement.dir`. This is out of the admin scope the directive targeted; the public *navbar* is already pinned `dir="rtl"` (`frontend/src/components/Header.tsx:59-65`, earlier session) and the site has no side panel (mobile nav is a full-width strip, `Header.tsx:141-161`). Page-content mirroring is the site's deliberate RTL design (`frontend/src/index.css:184,304-318`). Awaiting a user decision if they want the body pinned too.

**Do not redo:**
- The direction pin is a **lang-file override, not Blade/CSS surgery** — `__('filament-panels::layout.direction')` is read at `vendor/filament/filament/resources/views/components/layout/base.blade.php:16`; do not re-pin by editing vendor or by forcing `dir` attributes in views.
- `html[lang="ar"]` (not `[dir="rtl"]`) is now the only locale signal in this stylesheet — three uppercase resets depend on it (`admin-chrome.blade.php`: eyebrow, stat label, table th). `dir="rtl"` will never match again; a selector written against it is dead code.
- The `.dark .fi-wi-stats-overview-stat` / `.dark .fi-ta-ctn` blocks look redundant (tokens already re-resolve) — they are spec'd intentionally as belt-and-braces against layered `dark:` utilities; leave them.
- Test count is **105**; `AdminLocaleTest` Arabic test asserts `dir="ltr"` deliberately — do not "fix" it back to rtl.
- `AdminDashboardTest` string assertions (`Welcome back`, tagline, `Recent Listings`, …) were intentionally preserved by the welcome-card rewrite; the greeting was not split into the template's two-tone form for exactly this reason (spec §4).

## Evidence

- Spec conformance: every selector/value above traces to `audits/2026-10-08-ux-designer-dashboard-restyle-spec.md` §2 (implemented file order §2.6); spec method = compiled-CSS reads + `Color::calculateContrastRatio` (spec header, lines 5).
- Direction-pink mechanism proof: `FileLoader::loadNamespaced` → `loadNamespaceOverrides` merge at `vendor/laravel/framework/src/Illuminate/Translation/FileLoader.php:107-120`; vendor values at `vendor/filament/filament/resources/lang/{ar,en}/layout.php:5`.
- ux-designer decisions cited here (navy sidebar, cool canvas, rejected template status colours) are that agent's spec findings, not mine — see `audits/2026-10-08-ux-designer-dashboard-restyle-spec.md` §3 and §1.5, and its companion `audits/2026-10-08-handoff-ux-designer-to-frontend-engineer.md`.
- Public-site claims: `frontend/src/components/Header.tsx:59-65` (header pin comment + markup), `frontend/src/lib/i18n.tsx:392-393` (document dir flip), `frontend/src/index.css:184,304-318` (deliberate dir-scoped rules).
