# Assistant — Phase 2 a11y fixes applied (2026-10-15 audit findings #1–#3)

**Date:** 2026-10-18 · **Agent:** assistant · **Scope:** `frontend/src` only
**Source:** `2026-10-15-accessibility-specialist-phase2-forms.md` + its handoff
`2026-10-15-handoff-accessibility-specialist-to-frontend-engineer.md`.
**Owner decisions (asked, answered):** #1 close-on-focus-out (chosen over Escape-only);
#3 restore the `<main>` focus ring. #2 decided by assistant per the audit's own
assessment — see below.

## What changed

| # | Finding | File | Change |
|---|---|---|---|
| 1 | 2.4.11 — panel obscures focused controls | `src/components/TypeMultiSelect.jsx:30-38` | `onBlur` on the `<details>`: closes it when `relatedTarget` is outside. Checkbox toggles keep focus inside, so multi-select is unaffected. Docblock updated (it claimed "stays open until the summary is clicked again" — stale) |
| 3 | 2.4.7 — `<main>` focus indicator suppressed | `src/App.jsx:134-138` | Removed `outline-none`; the global `:focus-visible` rule (`index.css:189-193`) now applies. Browsers suppress `:focus-visible` after pointer interaction, so mouse navigation stays visually quiet — the scoping the audit suggested, for free |
| 2 | 4.1.3 — RouteFallback is not a live region | — | **Decided: leave as-is** (the audit asked for the decision to be recorded either way). Reasons: (a) the naive fix — `role="status"` on the `<p>` — is the known-bad same-moment live-region pattern the audit itself forbids; (b) the proper fix (a persistent `role="status"` container in `App`) buys little because `RouteFocus` already moves focus into `#main`, which contains the loading text, so the common SPA-navigation case is announced; (c) the remaining gap — completion never announced — is true of every SPA route change, not of Suspense, and fixing it is a separate, larger piece of work |

## Verified

- `npm run build` → clean (462 ms, all chunks).
- `grep outline-none src/App.jsx` → only the explanatory comment remains.
- The `FilterBar` → `TypeMultiSelect` contract (`{ types, value, onChange }`) is unchanged;
  no other caller exists.

## Not verified — standing gaps

- **No browser, no AT on this box.** Finding #1 was tagged "requires interaction": whether
  the panel covered the buttons at each viewport is geometry the audit could not measure;
  the fix removes the mechanism (a persistently-open overlay), but a keyboard walk at
  320px and 1280px is still owed, as is any screen-reader pass. This closes the *code*
  items, not the conformance checklist in §"Not verified" of the source audit.
- The 4 observation-tier items in the audit (disabled cascade reason discoverability,
  Entrust phone "(اختياري)" label, stale field errors, size-hint association) were
  **not** actioned — they were filed as deliberate product choices, not findings.
