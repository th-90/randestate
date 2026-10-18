# Accessibility audit — Phase 2 frontend refactor (forms extraction + TypeMultiSelect + Suspense)

**Date:** 2026-10-15
**Auditor:** `accessibility-specialist`
**Standard:** WCAG 2.2, conformance target **Level AA** (criterion numbers are WCAG 2.2)
**Scope read:** `src/components/TypeMultiSelect.jsx`, `src/components/PersonFields.jsx`,
`src/components/LocationCascade.jsx`, `src/components/LeadForm.jsx`,
`src/components/FilterBar.jsx`, `src/components/Footer.jsx`, `src/pages/Contact.jsx`,
`src/pages/Entrust.jsx`, `src/pages/PropertyRequest.jsx`, `src/App.jsx`,
`src/index.css` (form/focus rules), plus the backend validation contracts that
supply the error keys (`app/Http/Requests/Store{Contact,Entrustment,PropertyRequest,Newsletter}Request.php`,
`app/Support/DlsCascade.php`).
**Baseline:** `audits/2026-10-05-accessibility-specialist-frontend.md`,
`audits/2026-10-07-accessibility-specialist-dark-mode-contrast.md`.

---

## Method — what actually ran

| Check | Status |
|---|---|
| Static read of every file in scope + the backend error-key contracts | **done** |
| IDREF cross-check: every backend error key vs every `Field id` in the new components | **done** — command + output in §Q2 |
| Structural greps (ARIA, live regions, `disabled`, `outline-none`, `tabIndex`, `htmlFor`) | **done** — commands below |
| Automated scanner (axe / Lighthouse / pa11y) | **NOT RUN** — no scanner installed, no browser on this box |
| Keyboard walkthrough (Tab order, focus visibility, focus return, Esc) | **NOT PERFORMED** — no browser |
| Screen-reader pass (NVDA / VoiceOver / TalkBack) | **NOT PERFORMED** — no AT |
| Reflow at 320px, 200% / 400% zoom, forced-colors | **NOT PERFORMED** — no browser |

**Nothing in this report is a clearance.** Each finding is tagged
**statically verifiable**, **requires interaction**, or **requires AT**.

---

## Summary — worst first

| # | Sev | SC | Finding | Location |
|---|---|---|---|---|
| 1 | **Medium** | 2.4.11 | TypeMultiSelect's open panel never closes on focus-out; on narrow viewports it can entirely obscure the focused submit/reset buttons. **Regression** — the old panel closed on outside-click/Escape. | `src/components/TypeMultiSelect.jsx:30-46`; `src/components/FilterBar.jsx:254-266,289-299` |
| 2 | Low | 4.1.3 | `RouteFallback` is a plain `<p>` with no live region; the loading state is only announced incidentally (focus lands on `#main`, which contains it). | `src/App.jsx:101-105,136` |
| 3 | Low | 2.4.7 | `<main outline-none>` suppresses the focus indicator after every route change / skip-link activation. **Carried forward** from 2026-10-07 #8, unchanged. | `src/App.jsx:134` |

**No High finding.** The refactor is clean on the two questions that mattered most:
the `<details>`/`<summary>` rewrite is a genuine improvement over the invalid
`role="listbox"`/`role="option"` markup, and every backend error key still resolves
to a real `Field id` (Q2 verified below).

---

## Detail

### 1. Medium — the TypeMultiSelect panel stays open and can obscure the focused controls

**Criterion:** SC 2.4.11 Focus Not Obscured (Minimum) (Level AA, new in WCAG 2.2)
**State:** **requires interaction** — the mechanism is static; the geometry needs a browser.

The disclosure is a native `<details>` with an absolutely-positioned panel:

```
src/components/TypeMultiSelect.jsx:30   <details className="group relative">
src/components/TypeMultiSelect.jsx:42-46  <div role="group" … className="absolute z-20 mt-1 w-full …">
```

Native `<details>` does not close when focus leaves it, and the refactor removed the
old outside-click/Escape effect (the file's own comment records the removal:
`TypeMultiSelect.jsx:8-12` — *"needed a hand-rolled outside-click/Escape effect"*).
So once opened, the panel stays open while the user tabs onward.

The panel is `absolute`, so it does not push the layout — it overlays whatever is
below. In `FilterBar` the type filter sits in the row at `FilterBar.jsx:254-266`,
and the **submit ("بحث") and reset buttons are in the very next row**:

```
src/components/FilterBar.jsx:289-299   <div className="flex flex-wrap items-center justify-center gap-3 col-span-full">
src/components/FilterBar.jsx:290         <button type="submit" className="btn w-44">
src/components/FilterBar.jsx:295         <button type="button" className="btn-secondary w-44" onClick={reset}>
```

On a narrow viewport the details is `w-full` (`FilterBar.jsx:255`), so the panel spans
the full width and sits directly over that button row. A keyboard user who tabs out of
the last checkbox reaches the sort select (same row, to the side — not covered) and then
the submit/reset buttons, which are **entirely hidden** by the still-open panel. Scrolling
does not help: the panel is anchored to the details and moves with the page.

**Why this is a regression:** the previous implementation dismissed on outside-click and
Escape, so the panel could not persist over the controls below. The new one can.

**Fix — smallest, in the shared component (`TypeMultiSelect.jsx` only):** close the
disclosure when focus leaves it. A `focusout` handler on `<details>` that closes when
`relatedTarget` is outside the element is ~4 lines and restores the old behaviour without
re-introducing the hand-rolled outside-click listener:

```jsx
// TypeMultiSelect.jsx — on the <details>
onBlur={(e) => {
  if (!e.currentTarget.contains(e.relatedTarget)) e.currentTarget.open = false;
}}
```

(An Escape handler is the alternative, but focus-out is what actually removes the
obscuring condition.) Do **not** close on every checkbox toggle — this is a multi-select.

**Not proven:** whether the panel covers the buttons at every viewport width. On desktop
(`sm:w-56`, 224px) the horizontal overlap depends on the centred flex layout; on mobile
(`w-full`) it is certain. Confirm with a keyboard walk at 320px and 1280px.

---

### 2. Low — the Suspense fallback has no live region

**Criterion:** SC 4.1.3 Status Messages (Level AA)
**State:** **requires AT** — whether the loading state is announced depends on focus timing.

```
src/App.jsx:101-105   function RouteFallback() { … return <p className="mx-auto … text-ink-muted">{t('common.loading')}</p>; }
src/App.jsx:136       <Suspense fallback={<RouteFallback />}>
```

`RouteFallback` is a plain `<p>` — no `role`, no `aria-live` (verified:
`grep -n "role=\|aria-live\|aria-busy" src/App.jsx` → only the `main` line, no live region).

**Assessment — acceptable in the common case, with a caveat.** On SPA navigation,
`RouteFocus` moves focus into `#main` on every pathname change:

```
src/App.jsx:108-124   RouteFocus … document.getElementById('main')?.focus();
```

`#main` is the parent of the Suspense boundary (`App.jsx:134` vs `:136`), so it persists
while the fallback renders inside it. Focus therefore lands on a region that contains the
loading text, and screen readers announce the focused region's content — the loading state
is conveyed incidentally, without a live region.

Two gaps remain, both unverifiable here:

- **Completion is never announced.** `RouteFocus` fires only on `pathname` change, not when
  the lazy chunk resolves, so the arrival of the real content is silent. (This is the same
  as any route change, not specific to Suspense.)
- **Direct load of a lazy route.** `RouteFocus` deliberately skips the first render
  (`App.jsx:113-117`), so on a cold load of `/contact` etc. nothing moves focus and nothing
  announces the fallback. The browser's own page-load UI covers this in practice.

**Fix — optional, and do not do it naively.** Adding `role="status"` to the `<p>` itself is
the known-bad pattern (a live region inserted at the same moment as its own text is
announced inconsistently across NVDA/VoiceOver/Chrome — the same caveat recorded in the
2026-10-05 audit, finding #2). If robust announcement is wanted, render a **persistent**
`role="status"` container in `App` and let the fallback write into it. Given the focus
mitigation above, leaving it as-is is defensible; record the decision either way.

---

### 3. Low — `<main>` suppresses its focus indicator

**Criterion:** SC 2.4.7 Focus Visible (Level AA)
**State:** **requires interaction** — carried forward unchanged from 2026-10-07 finding #8.

```
src/App.jsx:134   <main id="main" tabIndex={-1} className="flex-1 outline-none">
```

`outline-none` overrides the global `:focus-visible` rule (`src/index.css:189-191`).
`RouteFocus` (`App.jsx:120`) and the skip link (`App.jsx:91-97`) both target this element,
so after every route change and every skip-link activation there is no visible confirmation
of where focus now sits. Not a regression — the line is unchanged — but it is still open.

**Fix (needs a product decision, not prescribed):** drop `outline-none`, or scope it so only
pointer-initiated focus is quiet (`focus-visible:outline-2 focus-visible:outline-focus`).

---

## Answers to the four questions

### Q1 — Does the `<details>`/`<summary>` multi-select preserve conformance?

**Yes, and it is an improvement.** The old `role="listbox"`/`role="option"` panel nested
interactive checkboxes inside options, which is invalid ARIA; the native disclosure removes
that. Specifically:

- **Summary accessible name — adequate.** The summary's text content is
  `t('filter.typeLabel', { value: selection })` (`TypeMultiSelect.jsx:34`), which resolves to
  **"نوع الأرض: الكل"** (or "…: تم تحديد N" / the single type name) — i18n keys at
  `src/lib/i18n.jsx:91` (ar) and `:281` (en). That names the control *and* its current value,
  the same way a `<select>`'s value is exposed. Native `<summary>` also exposes the
  expanded/collapsed state, so no `aria-expanded` is needed (adding one would be redundant).
- **Checkbox group — labelled.** `role="group"` + `aria-label={t('label.landType')}`
  (`TypeMultiSelect.jsx:42-44`; key at `i18n.jsx:70`/`:260`). Each checkbox is wrapped in a
  `<label>` with its visible text (`:51-65`), so every checkbox has an accessible name.
- **Loss of outside-click/Escape — not a WCAG failure.** SC 2.1.2 No Keyboard Trap is
  satisfied: the user can always Tab out of the panel and re-activate the summary to close
  it. Escape-to-close is APG guidance for menus/dialogs, not a requirement for a disclosure
  widget. **However**, the panel's persistence is the mechanism behind finding #1 (2.4.11) —
  the problem is not the missing Escape key, it is that the panel stays over the controls
  below.
- **State is not conveyed by colour alone.** The chevron rotates 180° on open
  (`TypeMultiSelect.jsx:38`, `group-open:rotate-180`) — an orientation change, not a colour
  change — and the checkbox's checked state is native. SC 1.4.1 is met.
- **Focus visibility on the summary.** The summary carries `.input`
  (`TypeMultiSelect.jsx:31`), which has `focus:border-focus focus:ring-2 focus:ring-focus/25`
  and **no** `focus:outline-none` (`src/index.css:390-392`), so both the ring and the global
  `:focus-visible` outline apply. Target height is `min-h-11` = 44px. ✓

### Q2 — Are all controls still labelled and are errors still associated and announced?

**Yes — verified end to end, including the id/error-key match.**

- **Labelling.** `Field` renders `<label htmlFor={id}>` and injects the same `id` into its
  single child via `cloneElement` (`LeadForm.jsx:63-70`). Every `Field` in the two new
  components wraps exactly one control (`PersonFields.jsx:16-63`, `LocationCascade.jsx:43-113`),
  so `Children.only` is satisfied and every `htmlFor` resolves. No orphan labels, no duplicate
  ids on any page (Contact: 6 fields; Entrust: 11; PropertyRequest: 13 — all unique).
- **Error association.** `Field` injects `aria-invalid` and `aria-describedby={id}-error`
  when an error exists (`LeadForm.jsx:66-70`), and renders the message at that id
  (`:78-82`). The IDREF is only present when the `<p>` is, so it never dangles.
- **Announcement.** `useLeadSubmit` moves focus to the first invalid field by id
  (`LeadForm.jsx:48-54`), so the field's label + `aria-describedby` are read on focus. The
  `idPrefix` parameter (`:11`) fixes the 2026-10-07 #2 focus-steal: the footer passes
  `'newsletter-'` (`Footer.jsx:10`) and its input id is `newsletter-email` (`Footer.jsx:87`),
  so the lookup now lands on the footer's own field instead of an unrelated form's `#email`.
- **The id ↔ backend-key match — verified.** Every key the backend can return has a matching
  `Field id`:

```
$ grep -n "=> \['" backend/app/Http/Requests/Store{Contact,Entrustment,PropertyRequest}Request.php
first_name, last_name, email, phone, subject, message,
property_type_id, governorate_id, dls_district, village_code, basin_number,
plot_number, size, description, min_price, max_price, min_size, max_size

$ grep -n "errors()->add" backend/app/Support/DlsCascade.php
dls_district (:42,:55), governorate_id (:49), village_code (:61,:67), basin_number (:73)
$ grep -n "errors()->add" backend/app/Http/Requests/StorePropertyRequestRequest.php
max_price / max_size (:67, via validateRange)
```

All of these appear as `Field id` in the new components:
`PersonFields.jsx:16,27,40,52`; `LocationCascade.jsx:43,66,83,99`;
`Entrust.jsx:70,83,99,116`; `PropertyRequest.jsx:72,93,103,118,128,145`;
`Contact.jsx:47,57`. **No orphan error key** — every 422 message has a field to land on and
a focus target. (The cross-field `after()` errors from `DlsCascade` and `validateRange` are
the ones most likely to have been missed; they are covered.)

- **`required` signalling preserved.** Counts match the pre-refactor audit exactly:
  Contact 5 (first/last/email/subject/message), Entrust 6 (first/last/email/governorate/
  district/description), PropertyRequest 3 (first/last/email). `phone` is correctly not
  required (nullable in all three requests). `noValidate` is still on the forms, so the
  `required` semantics reach AT without re-enabling the browser's validation UI.
- **`autoComplete` preserved** on all four person fields: `given-name`, `family-name`,
  `email`, `tel` (`PersonFields.jsx:21,32,45,59`).

### Q3 — Is the plain `<p>` Suspense fallback acceptable?

See finding #2. Short answer: **acceptable in the common SPA-navigation case** because
`RouteFocus` moves focus into `#main`, which contains the fallback, so the loading text is
announced as part of the focus move. It is **not** a live region, so the *completion* is
never announced and a cold load of a lazy route announces nothing — but neither is a proven
4.1.3 failure. If you want it robust, use a persistent `role="status"` container, not
`role="status"` on the `<p>` itself.

### Q4 — Regressions vs the two prior audits

**No prior finding has regressed.** The refactor preserved every fix that touches the
changed files:

| Prior finding | Status after Phase 2 | Evidence |
|---|---|---|
| 2026-10-05 #1 — form errors never announced | **Fixed, preserved** | focus effect `LeadForm.jsx:48-54`; `aria-invalid`/`aria-describedby` `:66-70` |
| 2026-10-05 #6 — success unmounts form, focus → body | **Fixed, preserved** | `SuccessBanner` self-focuses `LeadForm.jsx:104-106`, `tabIndex={-1}` `:112` |
| 2026-10-05 #16 — no required signalling | **Fixed, preserved** | counts above; `PersonFields.jsx:19,30,43`; `LocationCascade.jsx:45,68` |
| 2026-10-05 #17 — `.input` cancels the focus outline | **Fixed, preserved** | `src/index.css:390-392` has no `focus:outline-none` |
| 2026-10-07 #2 — newsletter error silent / steals focus | **Fixed, preserved** | `role="alert"` `Footer.jsx:110`; `idPrefix` `Footer.jsx:10` |
| 2026-10-07 #8 — `<main outline-none>` | **Unchanged** | `App.jsx:134` → carried forward as finding #3 |

**New regression introduced by Phase 2:** finding #1 (the TypeMultiSelect panel no longer
dismisses on focus-out, so it can obscure the controls below). This is the only behaviour
the refactor made worse.

---

## Observations — real, but no cleanly-applicable WCAG 2.2 AA criterion

Filing these as findings would mean inventing an SC number. Listed separately so the
conformance table stays honest.

1. **Cascade selects are `disabled`, so the reason is not discoverable.**
   `LocationCascade.jsx:70,86,102` disable district/village/basin until their parent is
   chosen. Native `disabled` *is* exposed to AT as "unavailable", so 4.1.2 is met — but the
   control is removed from the tab order and cannot explain *why* it is unavailable. If the
   reason needs to be discoverable, `aria-disabled` + a guarded `onChange` keeps it focusable.
   No SC strictly requires this; it is a deliberate choice to make.
2. **Entrust's phone label is not marked optional.** `PersonFields.jsx:53` renders
   `t('form.phone')` = "رقم الهاتف" when `phoneOptional` is false, and `Entrust.jsx:65` does
   not pass `phoneOptional` — yet `phone` is `nullable` (`StoreEntrustmentRequest.php:21`).
   The app's convention is that optional fields say "(اختياري)" (`i18n.jsx:155`). The label
   exists, so 3.3.2 is arguably met; this is an inconsistency, not a failure. Fix: pass
   `phoneOptional` in `Entrust.jsx:65`, or drop the prop and always mark it optional.
3. **Stale field errors persist after the input changes.** `useLeadSubmit` clears
   `fieldErrors` only on the next submit (`LeadForm.jsx:20`), so after a 422 the message
   stays until resubmit — including on a cascade field that a governorate change has just
   cleared and disabled. No SC applies; worth a `setFieldErrors({})` on change if it bites.
4. **The size hints are not associated with their inputs.** `Entrust.jsx:108-112` and
   `PropertyRequest.jsx:138-142` render the dunam conversion as a bare `<p>`. It is a hint,
   not an error, so `aria-describedby` is not required — but associating it would let a
   screen-reader user hear the conversion. Optional.

---

## Verified passes (record so nobody re-does them)

- **No new ARIA misuse.** `grep -rn "role=\|aria-" src/components/{TypeMultiSelect,PersonFields,LocationCascade}.jsx`
  → only `role="group"` + `aria-label` (`TypeMultiSelect.jsx:43-44`) and `aria-hidden` on
  decorative icons (`:33,37,63`). No `role="button"` on a native element, no `aria-hidden`
  on a focusable element, no positive `tabindex`.
- **No live regions in the new components** — correct: none of them updates asynchronously
  in a way that needs one (the cascade's dependent selects are populated by React Query, but
  the user's own selection drives them, so no announcement is owed).
- **Focus visibility on the summary** — `.input` keeps the ring and the global outline
  (`src/index.css:390-392`, `:189-191`); target height 44px (`min-h-11`).
- **Contrast of the new markup** — the summary and panel use the existing `ink`/`surface`
  tokens; the only new colours are `text-ink-muted` on decorative icons (aria-hidden) and
  `text-accent` on the decorative `Check` icon. No new text/UI pair was introduced, so the
  2026-10-07 contrast results still hold for these components.
- **`RouteFallback` contrast** — `text-ink-muted` on canvas: 4.79:1 light / 7.17:1 dark
  (2026-10-07 §Verified passes). Passes 1.4.3.
- **`<details>`/`<summary>` is native** — no `aria-expanded`/`aria-controls` needed; the
  browser owns open/close and focus. The panel is hidden from AT while closed (closed
  `<details>` content is not rendered).

---

## Not verified — what a real conformance pass still owes this codebase

Nothing below was performed. **No browser and no scanner exist in this environment.**

- [ ] **Keyboard walk, no mouse, every route.** Specifically: open the type filter, Tab
      through the checkboxes and out — does the panel obscure the submit/reset buttons
      (finding #1)? Does focus return sensibly? *No browser.*
- [ ] **Screen-reader pass (NVDA + Firefox, VoiceOver + Safari, TalkBack).** Specifically:
      what is announced when the summary opens/closes; whether the checkbox group's label is
      read; whether the loading fallback is announced on a cold load of a lazy route
      (finding #2); whether the 422 focus-move reads the field error.
- [ ] **320px reflow and 200% / 400% zoom** — the type-filter panel geometry (finding #1).
- [ ] **Forced-colors / Windows High Contrast** — the panel's `border-line-strong` and the
      checkbox's `accent-accent-solid` under forced colors.
- [ ] **Re-run an automated scanner** — none was available. Install `@axe-core/cli` and run
      it against a built preview. A green scan will **not** catch findings #1, #2 or #3.

**Conformance statement:** this is a defect list against WCAG 2.2 AA as read from source.
It is **not** a conformance claim and it is **not** a pass — no scanner ran and no assistive
technology was used. Whether this satisfies any jurisdiction is a question for a human.
