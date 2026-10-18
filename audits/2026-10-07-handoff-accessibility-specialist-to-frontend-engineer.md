# Handoff — accessibility-specialist → frontend-engineer

<!--
Fill every section. A section you had to think twice about is the one that
was going to cost the next team an hour. Delete no section — "Not done" with
nothing in it is itself information, so write "none".
-->

**Task:** Audit the 2026-10-07 visual refresh + dark mode in `randestate/frontend` —
independent contrast recalculation, theme-toggle review, regression sweep against
the 2026-10-05 audit, and a dark-mode classics pass. Read-only by instruction;
no source file was edited.
**State:** `done` (audit) — the fixes below are yours, not mine.
**Status update (assistant, same day):** findings 1–7 implemented and verified —
see `audits/2026-10-07-assistant-a11y-fixes.md`. Findings 8–9 intentionally left
(open product call / pre-`color-mix()` engines). Do not redo this round.

## Changed

No product files were touched. Two scratch files were written outside the repo.

| File | Change |
|---|---|
| `/tmp/opencode/a11y/contrast.mjs` | New — 156-pair WCAG contrast calculator (sRGB alpha compositing), inputs hand-transcribed from `src/index.css:30-154` |
| `/tmp/opencode/a11y/contrast2.mjs` | New — second pass for the glow-*over*-content case, where both fg and bg get composited |
| `audits/2026-10-07-accessibility-specialist-dark-mode-contrast.md` | New — the audit report |

## Verified

```
$ ls node_modules/.bin/
jiti nanoid rolldown tsc vite
```
→ **no scanner of any kind** (no axe / pa11y / lighthouse / playwright / puppeteer / chromium).
`grep -i "axe\|pa11y\|a11y\|lighthouse\|playwright\|puppeteer" package.json` → nothing.
**No automated scan backs any claim in the report.**

```
$ node /tmp/opencode/a11y/contrast.mjs
… total pairs: 156, failures: 22
```
Failures that are real findings: hero glow-b over content, `.lede` under glow-a,
dark `.btn-inverse` on the CTA band. The rest are documented exemptions
(disabled UI, decorative borders) — all listed under "What I did not flag".

```
$ node /tmp/opencode/a11y/contrast2.mjs
FAIL  [light] .btn primary white on blue  glow-b@0.55   2.41:1 (min 4.5)
FAIL  [dark]  .btn primary white on blue  glow-b@0.16   4.02:1 (min 4.5)
FAIL  [light] .lede ink-muted over brand-100  glow-b@0.55  2.11:1 (min 4.5)
FAIL  [light] [UI] .btn-secondary BORDER vs hero bg  glow-b@0.55  1.61:1 (min 3)
FAIL  [light] [UI] focus ring vs hero bg  glow-b@0.55  1.96:1 (min 3)
```

```
$ grep -rn "usePageTitle" src/
src/pages/Contact.tsx:8 · src/pages/PropertyRequest.tsx:9 · src/pages/Home.tsx:10
src/pages/Listings.tsx:22 · src/pages/PropertyDetail.tsx:14 · src/pages/Entrust.tsx:9
src/lib/usePageTitle.ts:9 · src/App.tsx:7,66
```
→ all 6 routes + 404 covered; prior High #4 (single static `<title>`) confirmed fixed.

```
$ grep -n "z-index\|isolation" src/index.css
(no output)
```
→ this is what makes `.hero` not a stacking context and lets glow-b paint over content.

**Could not be run:** every browser-dependent check. No browser exists here.
Keyboard walk, screen reader pass, 320 px reflow, 200 % zoom, focus-visibility
confirmation and glow-alpha measurement are all outstanding — see the
"Not verified" section of the report.

## Not done / do not redo

**Deliberately not done:**

- **No source edits.** The task specified a read-only audit. Nine findings with
  exact fixes are written up; implementing them is `frontend-engineer`'s call.
- **No automated scan.** Nothing was installed. Do not treat the absence of
  scanner output as a clean scan — findings #1, #2, #5, #7 and #8 would very
  likely *pass* axe and still be real.
- **No `--glow-b` alpha reduction proposed**, even though dropping it to α0.15
  (light) / α0.08 (dark) would clear SC 1.4.3. It throws away the design effect.
  The two-line `isolation: isolate` + `z-index: -1` fix costs nothing.
- **No single border colour proposed for `.btn-inverse` across both themes.**
  Light `#1d4ed8` against the light band `#2563eb` is **1.30:1** — that would
  break a currently-passing mode. Hence the dark-scoped rule only.
- **`forced-colors` / `prefers-contrast: more`** — no custom handling exists
  anywhere in `src/index.css`; not audited, out of scope for this pass.

**Do not redo:**

- **All 17 findings from `2026-10-05-accessibility-specialist-frontend.md` are
  already fixed or accounted for.** The sweep with per-item evidence is in the
  report's "Regression sweep" table. Two carry forward as new findings
  (prior #2 → new #2, prior #10 → new #5); the other 15 are closed. Re-checking
  them is wasted effort.
- **Contrast is already recomputed** — 156 pairs across both themes, plus the
  glow-overlay pass. Don't re-derive `ink-faint`, `line-strong`, focus rings or
  the CTA band by hand.
- **The gallery DOES have `aria-current`** (`Gallery.tsx:69`) and nav links DO
  get `aria-current="page"` (react-router `NavLink`). I chased both and they are
  not gaps.
- **`.btn-secondary`'s white fill vs the hero background (1.05–1.22:1) is NOT a
  violation.** The border carries the boundary at 3.0019:1. Only the border
  *under glow-b* fails (1.61:1), and that is part of finding #1.
- **`Home.tsx:20`'s `relative` is load-bearing** — it is the only reason glow-a
  stays *behind* the hero text. Don't remove it as "unused"; fix glow-b in CSS
  with `isolation` + `z-index: -1` instead.

**Open questions for frontend-engineer:**

- Finding #2 needs a **product decision**: should the footer newsletter announce
  its error only (`role="alert"`, focus stays on Subscribe), or also move focus?
  My recommendation is announce-only for the footer and keep the focus-move for
  Contact/Entrust/Request — but that is a UX call, not mine.
- Finding #4's dark border on `.btn-inverse` needs a **design sign-off** —
  it adds a visible 1 px border that light mode does not have.
- Finding #8 (`main outline-none`) is flagged, not prescribed. Whether a
  programmatic region target should show a focus ring is a standing debate;
  decide once and apply consistently.
- After fixing, **install a scanner** (`@axe-core/cli` in devDependencies) and
  run it against a built preview. That is still owed to this codebase and I
  could not do it.

## Evidence

Every claim above is backed by either a command in Verified or a `file:line`
citation in `audits/2026-10-07-accessibility-specialist-dark-mode-contrast.md`,
which carries the full detail: per-finding SC citations, computed ratios with
both hex values, the exact fix for each, the theme-toggle review, the
dark-mode-classics table, the verified-passes list, and the complete
"could NOT verify without a browser" checklist.

Paint-order reasoning for finding #1 (the one non-obvious mechanism):

- `src/index.css:429-433` — `.hero { position: relative; }`, no `z-index`, no
  `isolation` → not a stacking context.
- `src/index.css:436-443` — both pseudos `position: absolute`, no `z-index`.
- `src/pages/Home.tsx:20` — content wrapper `relative`, no `z-index`.
- CSS 2.1 Appendix E §E.2: positioned `z-index: auto` descendants paint in
  **tree order** → `::before`, content `div`, `::after` → **glow-b is on top**.
