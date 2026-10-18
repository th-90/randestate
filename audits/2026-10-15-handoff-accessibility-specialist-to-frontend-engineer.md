# Handoff — accessibility-specialist → frontend-engineer

**Task:** WCAG 2.2 AA audit of the Phase 2 frontend refactor (TypeMultiSelect rewrite,
PersonFields/LocationCascade extraction, RouteFallback). Asked by the user; read-only —
no source file was edited.
**State:** `done` (audit complete; fixes not applied — see "Deliberately not done")

## Changed

No files were edited. This handoff carries findings only.

| File | Change |
|---|---|
| — | none (read-only audit) |

## Verified

Full report: `audits/2026-10-15-accessibility-specialist-phase2-forms.md`.

The two questions that mattered most came back clean:

```
$ grep -n "=> \['" backend/app/Http/Requests/Store{Contact,Entrustment,PropertyRequest}Request.php
first_name, last_name, email, phone, subject, message, property_type_id,
governorate_id, dls_district, village_code, basin_number, plot_number, size,
description, min_price, max_price, min_size, max_size
$ grep -n "errors()->add" backend/app/Support/DlsCascade.php
dls_district (:42,:55), governorate_id (:49), village_code (:61,:67), basin_number (:73)
```

Every backend error key resolves to a real `Field id` in the new components — no orphan
422 message, no missing focus target. `required` counts and `autoComplete` are preserved
from the pre-refactor audit. No prior finding regressed.

## Not done / do not redo

**Deliberately not done:**
- **No fixes applied.** The task was explicitly read-only. The three findings below are
  yours to action.
- **No keyboard / screen-reader / zoom pass.** No browser or AT on this box. Every
  "requires interaction" / "requires AT" tag in the report is a real gap, not a pass.

**Do not redo:**
- **Do not re-add `role="listbox"`/`role="option"` to TypeMultiSelect.** The native
  `<details>`/`<summary>` rewrite is correct and is an improvement; the old markup nested
  interactive checkboxes inside options (invalid ARIA). The only thing to restore is
  dismissal-on-focus-out (finding #1), not the old ARIA.
- **Do not add `aria-expanded`/`aria-controls` to the `<summary>`.** Native `<summary>`
  already exposes the expanded state; adding them is redundant ARIA.
- **Do not add `role="status"` to the `RouteFallback` `<p>` itself.** A live region inserted
  at the same moment as its own text is announced inconsistently (recorded in the
  2026-10-05 audit, finding #2). If you want robust announcement, use a persistent
  `role="status"` container in `App`.
- **Do not "fix" the disabled cascade selects by removing `disabled`.** Native `disabled`
  is exposed to AT as unavailable; the observation is only that the *reason* is not
  discoverable. That is a product decision, not a bug.

**Open questions for frontend-engineer:**
- Finding #1 (2.4.11): is closing the panel on focus-out acceptable UX for a multi-select,
  or do you want Escape-only? Focus-out is what removes the obscuring condition; Escape
  alone does not.
- Finding #3 (`<main outline-none>`): product decision — keep the quiet region focus or
  restore the indicator.

## Evidence

- Finding #1: `src/components/TypeMultiSelect.jsx:30-46` (panel is `absolute`, no
  focus-out close); `src/components/FilterBar.jsx:254-266` (placement) and `:289-299`
  (submit/reset buttons in the next row). Old dismissal behaviour recorded in the file's
  own comment, `TypeMultiSelect.jsx:8-12`.
- Finding #2: `src/App.jsx:101-105` (plain `<p>`), `:136` (Suspense), `:108-124`
  (`RouteFocus` focuses `#main` on pathname change, skips first render).
- Finding #3: `src/App.jsx:134` (`outline-none`); global rule `src/index.css:189-191`.
- Regression sweep: `audits/2026-10-05-accessibility-specialist-frontend.md`,
  `audits/2026-10-07-accessibility-specialist-dark-mode-contrast.md`.
