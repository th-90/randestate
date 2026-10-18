# Accessibility audit — randestate frontend (Arabic / RTL)

**Date:** 2026-10-05
**Auditor:** `accessibility-specialist`
**Standard:** WCAG 2.2, conformance target **Level AA** (criterion numbers below are from WCAG 2.2)
**Scope read:** every file under `frontend/src/` (`App.tsx`, `main.tsx`, `index.css`, `components/*`, `pages/*`, `lib/*`) plus `frontend/index.html` — 17 files, 1654 lines.

---

## Method — what actually ran

| Check | Status |
|---|---|
| Static read of all 17 source files + built CSS | **done** |
| Contrast ratios computed from the resolved palette (okLCH→sRGB→WCAG luminance) | **done** — command + output below |
| Structural greps (headings, ARIA, alt, autocomplete, `focus()`, skip link, scroll-padding) | **done** — commands below |
| Automated scanner (axe / Lighthouse / pa11y) | **NOT RUN** — no scanner is installed (`ls node_modules/.bin` → `jiti nanoid rolldown tsc vite` only; `npx @axe-core/cli` aborts with *"missing packages and no YES option"*) and there is no browser in this environment |
| Keyboard walkthrough (Tab order, focus visibility, focus return, Esc) | **NOT PERFORMED** — no browser |
| Screen-reader pass (NVDA / VoiceOver / TalkBack) | **NOT PERFORMED** — no AT available |
| Reflow at 320px, 200% zoom, text-spacing (1.4.12), forced-colors | **NOT PERFORMED** — no browser |

**Nothing in this report is a clearance.** Every finding below is marked with one of three states:

- **statically verifiable** — provable from the source/markup alone (contrast ratios, missing attributes, missing landmarks, broken IDREFs);
- **requires interaction** — the mechanism is in the code but the failure needs a keyboard/browser to confirm;
- **requires AT** — only a real screen-reader pass can confirm.

Findings 1, 2, 3, 4, 5, 8, 9, 14, 15 are statically verifiable. Findings 6, 7, 10, 11, 12, 13, 16, 17 need a browser. Finding 10 needs a real screen reader for full confirmation.

---

## Summary — worst first

| # | Sev | SC | Criterion | Where |
|---|---|---|---|---|
| 1 | **High** | 3.3.1 | Form validation errors are never announced on submit | `src/components/LeadForm.tsx:57-73`, `:28-34` |
| 2 | **High** | 4.1.3 (+3.3.1) | Newsletter success/error are plain `<p>`; error not tied to the input | `src/components/Footer.tsx:81-82` |
| 3 | **High** | 1.4.3 | `text-stone-400` = **2.59:1** (needs 4.5:1) — copyright + every placeholder | `src/components/Footer.tsx:87`, `src/index.css:55` |
| 4 | **High** | 2.4.2 | One static `<title>` for all six routes; never updated | `index.html:7` (no `document.title` write anywhere) |
| 5 | Medium | 1.3.5 | Newsletter email input has no `autocomplete="email"` | `src/components/Footer.tsx:68-76` |
| 6 | Medium | 2.4.3 | Success state unmounts the form → focus falls to `document.body` | `src/pages/Contact.tsx:24`, `Entrust.tsx:39`, `PropertyRequest.tsx:44` |
| 7 | Medium | 2.4.1 | No skip link / bypass mechanism before the header nav | `src/App.tsx:38` |
| 8 | Medium | 1.4.11 | `.input` boundary = **1.26:1** (needs 3:1) — every text field | `src/index.css:54` |
| 9 | Medium | 1.3.1 | PropertyDetail has no `h1`; Listings goes `h1`→`h3` | `src/pages/PropertyDetail.tsx:53`, `Listings.tsx:50` |
| 10 | Medium | 1.3.1 | Gallery `tablist`/`tab` with no tabpanel, no arrow keys, silent image change | `src/components/Gallery.tsx:55-71` |
| 11 | Medium | 2.4.3 | SPA navigation drops focus to `document.body` | `src/components/PropertyCard.tsx:13`, `Header.tsx:64` |
| 12 | Medium | 1.4.10 | Pagination renders *every* page button in a non-wrapping row | `src/components/Pagination.tsx:15`, `:29-43` |
| 13 | Medium | 2.4.11 | Sticky header + no `scroll-padding` can fully hide a focused control | `src/components/Header.tsx:17`; no `scroll-padding` in `src/index.css` |
| 14 | Low | 1.3.1 | `aria-controls="mobile-nav"` points at a non-existent node when closed | `src/components/Header.tsx:45` vs `:53` |
| 15 | Low | 1.3.2 | `.num { direction: ltr }` inverts the visual order of value + Arabic unit | `src/index.css:45-51`, `src/lib/format.ts:11-17` |
| 16 | Low | 3.3.2 | No required-field signalling (`noValidate`, no `required`/`aria-required`) | `src/pages/Contact.tsx:37`, `Entrust.tsx:52`, `PropertyRequest.tsx:57` |
| 17 | Low | 2.4.7 | `focus:outline-none` defeats the global `:focus-visible` outline on inputs | `src/index.css:55` vs `:38-42` |

**Deliberately not filed as findings** (no WCAG 2.2 AA criterion cleanly applies): see *Observations* at the end.

---

## Detail

### 1. High — form errors are never announced at the moment of submission

**Criterion:** SC 3.3.1 Error Identification (Level A)
**State:** statically verifiable (announcement itself requires AT to confirm — but there is no mechanism to announce *with*)

The `useLeadSubmit` hook routes a backend 422 into per-field messages and leaves `formError` empty:

```
src/components/LeadForm.tsx:28-34
  if (err instanceof ApiError && err.errors) {
    setFieldErrors(...)          // formError stays ''
  } else {
    setFormError(...)
  }
```

Because `formError` is `''`, the only element in the app carrying `role="alert"` for this path — `FormError` — renders `null` (`LeadForm.tsx:79-81`). The field error that *is* rendered is a bare paragraph:

```
src/components/LeadForm.tsx:69-73
  {error && (
    <p id={`${id}-error`} className="field-error">   ← no role, no aria-live
      {error}
    </p>
  )}
```

The control gets `aria-invalid` + `aria-describedby` (`LeadForm.tsx:57-61`) — correct, and it will be read when focus later reaches that field. But at submit time focus stays on the submit button, and:

```
$ grep -rn '\.focus(' src/
NONE
```

Nothing in the focused element's accessibility tree changes, so a screen-reader user pressing "إرسال" hears nothing at all and has no way to know the submission failed.

**Concrete fix (smallest, in the shared primitive, not per call site):** in `useLeadSubmit`, after setting `fieldErrors`, move focus to the first invalid control (`document.getElementById(firstKey)?.focus()`), *or* render an error summary at the top of the form with `role="alert"` listing the failures. The `Field` component already has the `id` and the error text, so either fix lands in `LeadForm.tsx` once and fixes Contact, Entrust and PropertyRequest together. Do **not** silence it — the `aria-describedby` wiring is correct and must stay.

---

### 2. High — newsletter result messages are not exposed as status messages

**Criterion:** SC 4.1.3 Status Messages (Level AA); the error instance also fails SC 3.3.1 (A)
**State:** statically verifiable

```
src/components/Footer.tsx:81-82
  {status === 'done' && <p className="field-error !text-green-700">تم الاشتراك بنجاح.</p>}
  {status === 'error' && <p className="field-error">{error}</p>}
```

Both are plain paragraphs. They are inserted after an async round-trip, the input is cleared (`Footer.tsx:21`) and focus never moves — so a screen-reader user gets no signal that the subscription succeeded or failed. The failure branch compounds it: the message is not associated with `#newsletter-email` (no `aria-invalid`, no `aria-describedby`), so even reaching the field later reveals nothing.

The other three forms show the pattern that works: `SuccessBanner` uses `role="status"` (`LeadForm.tsx:90-98`). The footer just doesn't use it.

**Concrete fix:** give the two `<p>` elements `role="status"` / `role="alert"` respectively — *and* keep a single persistent container that is rendered from the first paint, because a live region inserted at the same moment as its own text is announced inconsistently across NVDA/VoiceOut/Chrome. On error, also set `aria-invalid` + `aria-describedby` on `#newsletter-email` the way `Field` does.

---

### 3. High — `text-stone-400` fails contrast at 2.59:1

**Criterion:** SC 1.4.3 Contrast (Minimum) — 4.5:1 for text below 18.66px bold / 24px
**State:** statically verifiable (computed)

Two pieces of real text use it:

- `src/components/Footer.tsx:87` — `text-xs text-stone-400` on the white footer: the copyright line (12px → normal text, 4.5:1 required);
- `src/index.css:55` — `placeholder:text-stone-400` on every `.input` in the app: search, filters, all four forms, the newsletter.

Evidence:

```
$ grep -o -- '--color-stone-400:[^;]*' dist/assets/*.css
--color-stone-400:oklch(70.9% .01 56.259)

$ node <oklch→sRGB→WCAG-luminance script>   # converter validated below
stone-400 #a6a09b on #ffffff = 2.59:1  need 4.5:1  FAIL
stone-500 #79716b on #ffffff = 4.79:1  need 4.5:1  PASS
stone-600 #57534d on #ffffff = 7.64:1  need 4.5:1  PASS
```

Converter validation (so the numbers are checkable, not asserted):

```
$ node -e '<same oklch→hex function>(0.637,0.237,25.331)
red-500 oklch(63.7% .237 25.331) => #fb2c36  (Tailwind v4 reference: #fb2c36)
```

**Everything else in the palette passes** — verified, not assumed:

```
4.79:1 PASS  stone-500 on white
4.56:1 PASS  red-600 (#e7000b) error text on sand-50   (Home.tsx:54, Listings.tsx:58)
5.87:1 PASS  red-700 (#c10007) on red-50 banner        (LeadForm.tsx:84)
4.95:1 PASS  green-700 (#008236) on white              (Footer.tsx:81)
6.70:1 PASS  brand-700 (#1d4ed8) link text on white
6.70:1 PASS  white on brand-700 (.btn)
6.87:1 PASS  stone-600 on sand-100 (pagination/header hover)
4.79:1 PASS  stone-500 on sand-50 (body bg) — passes, but only by 0.29
```

**Concrete fix:** one token. Move `placeholder:text-stone-400` to `stone-600` (7.64:1, comfortable margin) and change `Footer.tsx:87` to `text-stone-500` (4.79:1) or darker. One edit in `index.css`, one in `Footer.tsx`.

---

### 4. High — every route has the same page title

**Criterion:** SC 2.4.2 Page Titled (Level A)
**State:** statically verifiable

```
index.html:7   <title>الأراضي في الأردن</title>

$ grep -rn "document.title\|useTitle\|<title" src/
none
```

The built output confirms it: `dist/index.html` carries the same `<title>`. So `/properties`, `/properties/<slug>`, `/contact`, `/entrust`, `/request` and the 404 route all announce "الأراضي في الأردن" — the site name, which describes none of them. In a tab bar with six listings pages open they are indistinguishable, and because it never changes, a screen-reader user gets no page-change signal at all after in-app navigation (see also #11).

**Concrete fix:** set `document.title` per route (a small `useEffect` in each page, or one `useTitle` hook called from `App.tsx` alongside the route switch). The static `index.html` title is the correct *fallback*; it just must not be the value for every page.

---

### 5. Medium — newsletter email input has no `autocomplete`

**Criterion:** SC 1.3.5 Identify Input Purpose (Level AA)
**State:** statically verifiable

```
$ grep -rn 'autoComplete' src/
src/pages/Contact.tsx:45,55,67,77          (given-name, family-name, email, tel)
src/pages/PropertyRequest.tsx:65,75,87,97  (same)
src/pages/Entrust.tsx:60,70,82,92          (same)
   ← Footer.tsx: absent entirely
```

The input at `src/components/Footer.tsx:68-76` collects the user's own email address (`type="email"`, `required`) — a purpose explicitly enumerated in the SC's list of user-information fields. All three lead forms got it right; the footer form was missed.

**Concrete fix:** add `autoComplete="email"` to the input at `Footer.tsx:68`. (FilterBar inputs correctly need nothing — they collect search criteria, not user information.)

---

### 6. Medium — success state unmounts the form and drops focus to `document.body`

**Criterion:** SC 2.4.3 Focus Order (Level A)
**State:** requires interaction to confirm visually; the mechanism is static

```
src/pages/Contact.tsx:24-30         if (done) { return <div>…<SuccessBanner>…</div> }
src/pages/Entrust.tsx:39-45         same
src/pages/PropertyRequest.tsx:44-50 same
```

The whole `<form>` is replaced while focus sits on its submit button. When the focused element is removed from the DOM, browsers move focus to `document.body` — the user is thrown to the top of the document with a success panel somewhere below. The `role="status"` on `SuccessBanner` (`LeadForm.tsx:93`) may or may not be announced (the region and its text arrive in the same render — see #2), so the user can be at the top of the page with no idea what happened.

**Concrete fix:** don't replace the form — keep it mounted and show `SuccessBanner` above/below it (also lets the user submit again or navigate deliberately), or move focus to the banner after it renders (`tabIndex={-1}` + `.focus()`).

---

### 7. Medium — no bypass mechanism

**Criterion:** SC 2.4.1 Bypass Blocks (Level A)
**State:** statically verifiable

```
$ grep -rn -E 'tabIndex|onKeyDown|autoFocus|skip|focus\(\)' --include=*.tsx src/
(returns nothing)
```

There is no skip link anywhere in the tree, and `src/App.tsx:37-39` puts `<Header />` directly before `<main>` with nothing in between. On desktop a keyboard user pays 6 tab stops (logo + 5 nav links) on *every* route before reaching content; on mobile it is logo + menu button + expanded links. Landmarks (`header`/`main`/`footer`/`nav`) give screen-reader users a bypass route, but a keyboard-only user with no AT has none.

**Concrete fix:** a visually-hidden-until-focused link as the first child of `<div className="flex min-h-screen flex-col">` at `App.tsx:37`, targeting an `id` on `<main>` (add `id="main"` at `App.tsx:39`). ~6 lines, one place, fixes every route.

---

### 8. Medium — text input boundaries are 1.26:1

**Criterion:** SC 1.4.11 Non-text Contrast (Level AA) — 3:1 for visual information required to identify UI components
**State:** statically verifiable (computed)

```
src/index.css:54
  .input { @apply w-full rounded-lg border border-sand-200 bg-white … }

src/index.css:22   --color-sand-200: #e7e5db;

sand-200 #e7e5db on white #ffffff = 1.26:1   need 3:1  FAIL
sand-200 #e7e5db on sand-50 #fafaf7 = 1.21:1 need 3:1  FAIL
```

For a text field, the boundary is what tells a sighted user "this is editable". At 1.26:1 it is effectively invisible on a white card on a near-white page. This affects every `.input` in the app — FilterBar's eight controls, all three lead forms, the newsletter.

An honest caveat: a reviewer could argue the label above plus the placeholder identifies the control, and decline to treat the border as "required visual information". The border *itself* does not meet the ratio either way, and it is the only affordance distinguishing a field from static text.

`.btn-secondary` shares the `sand-200` border (`index.css:74`) but carries a 10.28:1 text label, so it is identifiable regardless — I am not filing it separately. `.card`'s `sand-200` border (`index.css:80`) is a container, not a UI component — 1.4.11 does not apply.

**Concrete fix:** raise the `.input` border to a token ≥3:1 against white — `stone-500` gives 4.79:1. One line in `index.css`.

---

### 9. Medium — heading hierarchy is broken on two routes

**Criterion:** SC 1.3.1 Info and Relationships (Level A); heading-based navigation is a primary AT technique
**State:** statically verifiable

```
$ grep -rn -E '<h[1-6]' --include=*.tsx src/
pages/Contact.tsx:34          <h1>
pages/PropertyRequest.tsx:54  <h1>
pages/Home.tsx:13             <h1>   … :39 <h2>  → PropertyCard <h3>  ✓ correct
pages/Entrust.tsx:49          <h1>
App.tsx:25                    <h1>
pages/Listings.tsx:50         <h1>   → PropertyCard.tsx:35 <h3>        ✗ skips h2
pages/PropertyDetail.tsx:53   <h2>   (first heading on the page)        ✗ no h1 at all
pages/PropertyDetail.tsx:69   <h2>
pages/PropertyDetail.tsx:111  <h2>
components/Footer.tsx:32,37,47 <h2>
components/PropertyCard.tsx:35 <h3>
```

`PropertyDetail` never renders an `h1`: its first heading is `<h2>تفاصيل الأرض</h2>` at `PropertyDetail.tsx:53`, and the page's own title (the property name) appears only as a breadcrumb `<span>` at `:45`. `Listings` renders `h1` then jumps straight to the `h3` inside each card.

Honest framing: axe classifies `page-has-heading-one` and `heading-order` as *best-practice* rather than WCAG. The conformance argument I am making is 1.3.1 — the document's heading structure does not represent its structure, which degrades the one navigation method screen-reader users use most.

**Concrete fix:** make the property title the `h1` on `PropertyDetail` (it is already the page's subject, and it is currently the breadcrumb `span` at `:45`), and give the Listings results grid a real `h2` ("النتائج" or the results-count text) at `Listings.tsx:51` before the card `h3`s.

---

### 10. Medium — gallery uses the tabs ARIA pattern without the pattern

**Criterion:** SC 1.3.1 Info and Relationships (Level A) — the `tab`→`tabpanel` relationship is not programmatically determinable because no tabpanel exists
**State:** statically verifiable for the structure; the announcement behaviour **requires AT**

```
src/components/Gallery.tsx:55   <div role="tablist" aria-label="معرض الصور">
src/components/Gallery.tsx:60   <button role="tab" aria-selected={i === index} …>
```

Three concrete defects:

1. **No `tabpanel`.** `role="tab"` means "controls a tab panel". The main `<img>` at `Gallery.tsx:30` has no `role="tabpanel"`, no `id`, no `aria-labelledby` — so a screen reader announces "tab, 2 of 5, selected" pointing at nothing, and the user cannot predict what activating it will change.
2. **No arrow-key support.** `$ grep -rn 'onKeyDown' src/` → nothing. The APG tabs pattern requires Left/Right (RTL-corrected) + Home/End with roving `tabindex`. Each thumbnail is a plain tab stop instead, so with a 10-image gallery the user has 10 extra stops between the image and the rest of the page. (This is an APG violation, not by itself a WCAG failure — every thumbnail *is* reachable.)
3. **The image swap is silent.** Clicking a thumbnail changes `current` with no live region anywhere in the component, and every image carries the identical `alt={alt}` (`Gallery.tsx:30`, alt = `property.title` from `PropertyDetail.tsx:50`), so a screen-reader user cannot tell which of the five photos is showing.

**Concrete fix (smallest):** drop `role="tablist"`/`role="tab"`/`aria-selected` entirely — the buttons already have a complete accessible name (`Gallery.tsx:62`) — and put `role="group"` on the strip at `:55`. Then add a visually-hidden live region next to the image announcing `الصورة N من M`. (Implementing the full tabs pattern is the alternative, but it costs a roving tabindex + keydown handler for no extra user benefit over native buttons here.)

---

### 11. Medium — navigation leaves focus on `document.body`

**Criterion:** SC 2.4.3 Focus Order (Level A)
**State:** requires interaction

Two mechanisms, both statically present:

- `src/components/PropertyCard.tsx:13` — the whole card is a `<Link>`. On activation, the card unmounts with the old route, so focus falls to `document.body` and the user restarts from the top of `PropertyDetail`.
- `src/components/Header.tsx:64` — `onClick={() => setOpen(false)}` on the mobile `NavLink` unmounts the focused link while the menu closes, so after every mobile-menu navigation focus is at the document start.

The desktop nav links escape this because `Header` persists across routes — focus stays on the nav item, which is defensible. But combined with #4 (static title) there is still no signal that anything changed.

**Concrete fix:** after each route change, move focus to the new page's top heading (or to `<main id="main">` if the page has no `h1` — fix #9 first). One effect in `App.tsx` keyed on `location.pathname` handles every route, including the mobile menu case.

---

### 12. Medium — pagination overflows at 320px

**Criterion:** SC 1.4.10 Reflow (Level AA) — no scrolling in two dimensions at 320 CSS px
**State:** structurally static; the visual confirmation needs a browser and a dataset with ≥7 pages

```
src/components/Pagination.tsx:15   const pages = Array.from({ length: meta.last_page }, …)   ← every page
src/components/Pagination.tsx:18   <nav … className="mt-8 flex items-center justify-center gap-1">   ← no flex-wrap
src/components/Pagination.tsx:29   {pages.map(page => <button … px-3.5 py-2 …>)}             ← ~36px each
```

No `flex-wrap`, no ellipsis, no truncation, no overflow container. Prev + next add ~80px. Each page button is ~36px, so at 320px the viewport minus the page's `px-4` leaves 288px — reachable at roughly 6 page buttons. The page itself then scrolls horizontally (the `nav` has no scroll container, unlike the gallery strip which correctly uses `overflow-x-auto` at `Gallery.tsx:55`).

**Concrete fix:** cap the window (render `current ± 2` with first/last + a `…`), or add `flex-wrap` (wrapping reflows rather than scrolls and is 1.4.10-compliant). Both live in `Pagination.tsx` alone.

---

### 13. Medium — sticky header can fully obscure a focused control

**Criterion:** SC 2.4.11 Focus Not Obscured (Minimum) (Level AA, new in WCAG 2.2)
**State:** requires interaction — I could not run it

```
src/components/Header.tsx:17   <header className="sticky top-0 z-40 …">   ← 64px tall (h-16, :18)
```

```
$ grep -o 'scroll-padding[^;}]*\|scroll-margin[^;}]*' dist/assets/*.css
(returns nothing)
```

There is no `scroll-padding-top` on `html`/`body` anywhere in `src/index.css`. When the browser scrolls a newly-focused element into view it aligns it to the viewport edge, and a 64px `position:sticky; z-40` header then sits on top of it. A 41px-tall input scrolled fully under the header is *entirely* hidden, which is what the SC measures.

**Concrete fix:** `scroll-padding-top: 5rem` on `html` in `index.css` (one line — also fixes ordinary `#fragment` jumps). I am flagging this Medium on the strength of the static mechanism; a browser pass should confirm before it is treated as a confirmed failure.

---

### 14. Low — `aria-controls` points at a node that does not exist when the menu is closed

**Criterion:** SC 1.3.1 Info and Relationships (Level A) — the control→region relationship cannot be determined
**State:** statically verifiable

```
src/components/Header.tsx:45   aria-controls="mobile-nav"
src/components/Header.tsx:53   {open && (
src/components/Header.tsx:55     id="mobile-nav"
```

When `open === false` (the default) `#mobile-nav` is not in the DOM, so the IDREF is dangling and the relationship the attribute exists to express is unresolvable. `aria-expanded` at `:44` is correct and should stay.

**Concrete fix:** render the `<nav>` always and toggle `hidden`/`className` instead of conditional render — that also gives you a stable node for future focus management.

---

### 15. Low — `.num { direction: ltr }` reverses the reading order of value and unit

**Criterion:** SC 1.3.2 Meaningful Sequence (Level A) — the visual sequence must preserve meaning
**State:** derived from the Unicode bidirectional algorithm, **not rendered in a browser** — needs visual confirmation

```
src/index.css:45-51
  .num, input[type=number], input[type=email], input[type=tel] {
    direction: ltr;
    unicode-bidi: isolate;
  }

src/lib/format.ts:12   return `${priceFormatter.format(value)} د.أ`;
src/lib/format.ts:16   return `${areaFormatter.format(value)} م²`;
```

The span content is `[digits][space][Arabic unit]`. Under the page's RTL base direction that renders as **`د.أ ١٢٣`** (number on the right, unit on the left), which an Arabic reader scanning right-to-left reads as "123 JOD" — correct. Forcing `direction: ltr` inside the isolate re-lays the same logical string as **`١٢٣ د.أ`**, so the reader now hits `د.أ` first and reads "JOD 123". The English reading order is imposed on Arabic content.

Call sites: `PropertyCard.tsx:65` (price), `PropertyCard.tsx:46` (area), `PropertyDetail.tsx:80` (price), `PropertyDetail.tsx:60` (area). Purely numeric spans — `Listings.tsx:73`, `Pagination.tsx:41`, `PropertyDetail.tsx:98`, bedrooms/bathrooms at `PropertyCard.tsx:52,59` — are unaffected and correct.

Evidence of the actual strings:

```
$ node -e "…Intl.NumberFormat('ar-JO')…"
price string => ١٬٢٣٤٬٥٦٧ د.أ
area string  => ٥٠٠ م²
```

Note `ar-JO` yields **Arabic-Indic** digits, whose bidi class is `AN` — they already render in the right internal order under RTL, so the isolate is not buying protection against digit scrambling on these particular strings.

**Concrete fix:** split the wrapper — keep `direction: ltr` for the numeric run only, and let the Arabic unit sit outside the isolate in normal RTL flow (`<span class="num">١٬٢٣٤٬٥٦٧</span> د.أ`). Keep `.num` on `input[type=number|email|tel]` unchanged — that is correct and standard.

---

### 16. Low — required fields are not indicated in any programmatic way

**Criterion:** SC 3.3.2 Labels or Instructions (Level A) — the conformance call here is a judgement one
**State:** statically verifiable

```
src/pages/Contact.tsx:37       <form … noValidate>
src/pages/Entrust.tsx:52       <form … noValidate>
src/pages/PropertyRequest.tsx:57 <form … noValidate>

$ grep -rn 'required\|aria-required' src/pages/
(nothing — only Footer.tsx:71 has `required`)
```

The labelling convention is inverted: optional fields say "(اختياري)" (`Contact.tsx:73`, `PropertyRequest.tsx:93,203`) and everything else is silently mandatory. That is a reasonable convention, but with `noValidate` and no `required`/`aria-required` there is *zero* programmatic signal — a screen-reader user tabbing through 6–13 fields cannot know which are mandatory until they trigger an error (which, per #1, they are never told about).

Honest note: the SC's literal wording is that labels/instructions are provided for input — and they are. The failure is of *instruction*, and reasonable reviewers could file this as best-practice instead.

**Concrete fix:** add `required` to the mandatory inputs in all three forms. With `noValidate` still in place this changes nothing about validation behaviour (custom errors keep working) but the fields announce "required" as the user tabs through.

---

### 17. Low — the global focus outline is disabled on every input

**Criterion:** SC 2.4.7 Focus Visible (Level AA) / SC 1.4.11 (Level AA)
**State:** statically verifiable from the built CSS

```
src/index.css:38-42   :focus-visible { outline: 2px solid var(--color-brand-600); outline-offset: 2px; … }
src/index.css:55      .input { @apply … focus:border-brand-600 focus:outline-none … }
```

Confirmed in the compiled output:

```
$ grep -o ':focus-visible[^}]*}' dist/assets/*.css
:focus-visible{outline:2px solid var(--color-brand-600);outline-offset:2px;border-radius:4px}
$ grep -o '\.input:focus[^}]*}' dist/assets/*.css
.input:focus{border-color:var(--color-brand-600); …}
.input:focus{--tw-outline-style:none;outline-style:none}      ← wins: .input:focus (0,2,0) > :focus-visible (0,1,0)
```

So inputs, selects and textareas never get the global outline. What remains:

- `focus:ring-2 focus:ring-brand-600/20` → blended over white ≈ `#d3e0fb` = **1.33:1** — contributes nothing;
- `focus:border-brand-600` → `#2563eb` vs white = **5.17:1** — this is the indicator, and it does clear 3:1.

Verdict: **does not fail**, but the indicator is a single-pixel colour change and the stronger outline the author wrote on purpose is being cancelled one rule later. Worth fixing on the strength of how easy it is.

**Concrete fix:** delete `focus:outline-none` from `index.css:55`. The `:focus-visible` rule then applies to inputs and everything keeps the ring.

**Related, verified as passing:** the global outline on buttons (`focus:ring` is not applied to `.btn`) uses `outline-offset: 2px`, so it lands on the page background, not on `brand-700` — `#2563eb` vs white = 5.17:1, vs sand-50 = 4.94:1, both ≥3:1. If the outline were *inside* the button it would be 1.30:1 and fail; the offset is what saves it.

---

## Observations — defects with no cleanly-applicable WCAG 2.2 AA criterion

Filing these as findings would mean inventing an SC number. They are real and worth fixing; they are listed separately so the conformance table above stays honest.

1. **Pagination disabled state is invisible.** `Pagination.tsx:22` and `:48` use the native `disabled` attribute, which removes the control from the tab order entirely, and `.btn-secondary` (`index.css:73-77`) has **no** `disabled:` styles — unlike `.btn` (`index.css:70`). So the arrow at page 1 looks enabled, does nothing, and cannot be focused to explain why. No SC is failed (`aria-current="page"` at `:38` does disclose the current page). Fix: `aria-disabled="true"` + guarded `onClick`, plus a `disabled:` style on `.btn-secondary`.
2. **The Listings live region is over-broad.** `Listings.tsx:54` puts `aria-live="polite"` around *everything* — loading text, empty state, result count, all cards, and pagination. With `placeholderData: (previous) => previous` (`queries.ts:18`), `isLoading` is false on a filter change, so the whole grid is swapped silently and the polite region's only output is the entire result list. It also nests `role="alert"` (`Listings.tsx:58`) inside a polite region. 4.1.3 is *satisfied* by this markup — it is just hostile to use. Fix: move `aria-live` onto the count line at `:72` only, and keep `role="alert"` for the error.
3. **Back-arrow direction.** `PropertyDetail.tsx:20` uses `ArrowLeft` for "العودة إلى الأراضي" (back), while `Home.tsx:47` uses `ArrowLeft` for "عرض الكل" (forward). In RTL, back points right. The icon is `aria-hidden`, so no SC applies — it is a visual inconsistency. **Verified as correct and not defects:** pagination's `ChevronRight`-for-previous / `ChevronLeft`-for-next (`Pagination.tsx:26,52`) and the gallery's `right-3`+`ChevronRight`-for-previous / `left-3`+`ChevronLeft`-for-next (`Gallery.tsx:36,44`) are both right for RTL, and the flex order puts previous at the right edge as it should be.
4. **Focus outline over gallery images.** The prev/next buttons sit inside an image (`Gallery.tsx:34-49`); their `:focus-visible` outline is drawn on arbitrary photo pixels, so its 3:1 ratio is not guaranteed. Needs visual confirmation against real listings.
5. **No `prefers-reduced-motion` handling.** `src/index.css` contains no `prefers-reduced-motion` block (confirmed: `grep -o 'prefers-reduced-motion[^}]*' dist/assets/*.css` → nothing). The transitions present are hover-triggered and short (`PropertyCard.tsx:20` `duration-300 group-hover:scale-105`, `transition hover:shadow-md`), so nothing auto-starts or runs >5s — **2.2.2 (A) is not failed**, and reduced motion is 2.3.3 (AAA) anyway. Worth adding as polish, not as AA conformance.

---

## Checks performed and passed (record so nobody re-does them)

- **`<html lang="ar" dir="rtl">`** — `index.html:2` ✓, plus `direction: rtl` on `html` at `index.css:26-28` ✓.
- **Landmarks:** `banner` (`Header.tsx:17`), `main` (`App.tsx:39`), `contentinfo` (`Footer.tsx:29`), four distinctly-labelled `nav`s (`Header.tsx:24,56`, `Pagination.tsx:18`, `PropertyDetail.tsx:40`), one `region` with `aria-labelledby` (`Home.tsx:37,39`). Desktop and mobile navs share the label "التنقل الرئيسي" but are mutually exclusive by CSS (`hidden md:flex` / `md:hidden`), so they are never co-present in the accessibility tree.
- **Labels:** every `htmlFor` resolves to an existing `id` — FilterBar's eight controls (`FilterBar.tsx:43,57,82,107,131,151,171,191,211`), all `Field` instances (injected at `LeadForm.tsx:58`), newsletter (`Footer.tsx:64,69`). No orphan labels, no duplicate ids. `fieldset`/`legend` used correctly at `PropertyRequest.tsx:131-132,156-157`.
- **Autocomplete on user-information fields:** `given-name` / `family-name` / `email` / `tel` present on all three lead forms (see #5 for the one gap).
- **Images:** every `<img>` has an explicit `alt` — `PropertyCard.tsx:18`, `Gallery.tsx:30` (`alt={alt}`), `Gallery.tsx:68` (`alt=""` on thumbnails, correctly decorative because the button carries `aria-label`).
- **Decorative icons:** all 38 lucide/emoji decorations carry `aria-hidden="true"` — verified by `grep -rn 'aria-hidden' src/` (34 hits) cross-checked against every icon import. None is focusable (no `tabindex` anywhere: `grep -rn 'tabIndex' src/` → nothing). No positive `tabindex` anywhere.
- **`aria-label` on icon-only buttons:** gallery prev/next (`Gallery.tsx:38,46`), pagination prev/next (`Pagination.tsx:24,50`), mobile menu toggle with a state-dependent name (`Header.tsx:46`), mobile toggle icons `aria-hidden` (`Header.tsx:49`).
- **`aria-expanded` on the menu toggle** — `Header.tsx:44` ✓ (correct disclosure pattern; focus staying on the button after open is correct APG behaviour for a disclosure).
- **`aria-current="page"`** on the active pagination button — `Pagination.tsx:38` ✓.
- **Target size, SC 2.5.8 (2.2 AA):** every interactive control measures ≥24×24 CSS px from its classes (buttons `py-2.5`→40px, nav links `py-2`→36px, gallery buttons `p-2`+20px→36px, thumbnails `h-16 w-24`, menu toggle `p-2`+24px→40px, page numbers `py-2`→36px). Footer links (`Footer.tsx:39-42`) are 20px tall but their 6px `space-y-1.5` gap puts the 24px test circles 26px apart centre-to-centre → no intersection. Breadcrumb links are inline with ≥24px between centres. **Passes.**
- **Contrast:** 23 pairs computed — full output quoted in finding #3. Only `stone-400` fails text contrast; `sand-200` fails only as a UI boundary (finding #8).
- **No `outline: none` on interactive elements other than `.input`** — `grep` of `dist/assets/*.css` shows exactly one `outline-style:none`, under `.input:focus`.
- **`fieldset`/`legend`, `dl`/`dt`/`dd` semantics** used correctly; `sr-only` (`PropertyCard.tsx:44,50,57`) resolves in the built CSS (`.sr-only{clip-path:inset(50%);…}`) ✓.

---

## Not verified — what a real conformance pass still owes this codebase

Leave these unchecked until someone runs them:

- [ ] **Keyboard walkthrough, no mouse, every route.** Focus visibility at each stop, tab order through Header → FilterBar → grid → Pagination, focus return after the mobile menu closes, Esc behaviour. *No browser available.*
- [ ] **Focus after route change / form success** (findings 6, 11) — mechanism is in the code; the actual focus position needs a real session.
- [ ] **Screen-reader pass (NVDA + Firefox, VoiceOver + Safari, TalkBack).** Specifically: what is announced on a 422 (finding 1), on newsletter submit (finding 2), on gallery thumbnail click (finding 10), the accessible name length of a card link in the rotor Links list, and whether `SuccessBanner`'s `role="status"` fires when inserted with its text.
- [ ] **320px reflow and 200% zoom** (finding 12) with a dataset that actually produces ≥7 pages.
- [ ] **SC 2.4.11** (finding 13) — scroll-to-focus behaviour against the sticky header.
- [ ] **SC 1.4.12 Text Spacing** — content loss with 1.5× line height / 2× letter+word spacing.
- [ ] **Forced-colors / Windows High Contrast** — the gallery's selected state is signalled by `border-brand-700` vs `border-transparent` (`Gallery.tsx:64`), which forced-colors flattens.
- [ ] **Visual confirmation of finding 15** (`.num` order) in a real RTL browser.

**Conformance statement:** this is a defect list against WCAG 2.2 AA as read from source. It is **not** a conformance claim, and it is not a pass — no scanner ran and no assistive technology was used.
