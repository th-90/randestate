# Responsive-design audit — randestate frontend (static, read-only)

**Agent:** frontend-engineer · **Date:** 2026-10-07
**Scope:** `randestate/frontend/src/**` (16 `.tsx` + `index.css`, 17 files, 2 891 lines) — Home, Listings (+FilterBar), PropertyDetail, Contact, Entrust, PropertyRequest, Header, Footer, PropertyCard, Gallery, Pagination, LeadForm, App.
**Method:** static analysis only. **No browser, no playwright/chromium on this box → nothing was rendered.** Every width below is arithmetic derived from the CSS (source `src/index.css` + the current build `frontend/dist/assets/index-BScstawi.css`, which `stat` shows is newer than `src` — 14:35 vs 14:11, so it reflects the code under audit). Every finding carries a confidence label: **certain** = follows from cited CSS/layout rules; **needs-visual-check** = mechanism certain but the exact pixel/width threshold depends on font metrics or content I could not measure.
**Fixes are utility-level only** — no new deps, no `i18n.tsx` edits, `dir="rtl"` header row and the `w-24` language button untouched, no a11y regressions.
**I wrote no source file.** The only file I created is this report. One note for reproducibility: `src/lib/i18n.tsx` carries an mtime of 14:48 (after the 14:35 build) from a write that was not mine — I re-grepped every string this report cites in it (`i18n.tsx:16,31-35,177,199,212-216,358`) and they are byte-identical to what I read, so the citations stand; the built-CSS citations are Tailwind utility output and are unaffected by dictionary content.

---

## Summary (worst first)

| # | Severity | Location | Trigger width | What the user sees | Minimal fix | Confidence |
|---|----------|----------|---------------|--------------------|-------------|------------|
| 1 | **High** | `Footer.tsx:71,77,84` (grid `:34`) | **768–~900px (AR), 768–~975px (EN)** — iPad portrait 768/810/834 | Newsletter field + Subscribe can't fit the 224px column → row spills past the page edge → **whole page scrolls sideways**; Subscribe sits outside the container | `Footer.tsx:77` → `className="input min-w-0"` (alt: `flex-wrap` on `:71`) | mechanism **certain**; exact onset **needs-visual-check** |
| 2 | **Medium** | `Header.tsx:56` (+`:103`, `:118`) | **768–~1023px**, AR worst | Desktop nav turns on at `md` but the row (logo + 5 links + 192px toggles) is over budget → nav labels wrap to **two lines inside the 64px bar**, logo squeezed | `md:flex`→`lg:flex` (`:56`), `md:hidden`→`lg:hidden` (`:103`, `:118`) | direction **certain**; label widths estimated → **needs-visual-check** |
| 3 | **Medium** | `Header.tsx:50,53` | **≤~340px (320px floor)**, much worse in EN | Company name's longest word (`للإستثمار` / `Development`) can't wrap → overflows the logo box and **collides with the language toggle** | `Header.tsx:53` → `<span className="min-w-0 break-words">…</span>` | mechanism **certain**; overlap width **needs-visual-check** |
| 4 | **Medium** | `Footer.tsx:42-46`; `index.css:372` + `Home.tsx:59` | all widths, mobile most | Quick-link rows and "عرض الكل" are **~17–20px tall tap targets** — below WCAG 2.5.8's 24px AA minimum and far below this codebase's own 44px standard | add `inline-block py-1.5` to the four `<Link>`s; add `py-1.5` to `.link-arrow` | **certain** (heights from cited CSS) |
| 5 | **Medium** (data-dependent) | `PropertyDetail.tsx:88` | any width, only with long-token descriptions | `whitespace-pre-line` description with a URL/number run that has no spaces → **horizontal scroll** | add `break-words` to that `<p>` | logic **certain**; occurrence **needs-visual-check** (property descriptions are admin-entered, no seeds) |
| 6 | **Low** | `index.css:351,390,381`; `Header.tsx:129`; `Pagination.tsx:34,46,60` | mobile | `.btn`=40px, `.input`=42px, mobile nav rows=40px, desktop nav=36px, page numbers 36×44, arrows 40×44 — all miss 44 (AAA/HIG), all pass 24 (AA) | `min-h-11` in `.btn` and `.input` `@apply`; `py-2.5`→`py-3` (`Header.tsx:129`); `min-w-11` on `Pagination.tsx:46` | **certain** (derived from `--text-sm--line-height` + `--spacing`) |
| 7 | **Low** | `FilterBar.tsx:54` | 640–767px | Filter card is 1-column while every other form splits at 640 → **8 stacked full-width fields**, a ~1 000px-tall card on a tablet | `md:grid-cols-2` → `sm:grid-cols-2` (keep `lg:grid-cols-4`) | **certain** |
| 8 | **Low** | `Entrust.tsx:146` | exactly ~640–665px | 3 number inputs side-by-side: track ≈176px vs input intrinsic ≈175px → leftmost cell can nudge into the card's padding (uneven, not a page scroll) | `sm:grid-cols-3` → `sm:grid-cols-2 lg:grid-cols-3` | **needs-visual-check** |
| 9 | **Low** | `Pagination.tsx:25` | 320px with many pages | Every page number is rendered: ~7 per row at 320 → a 5–6 row (~280px) control under the grid; degrades as data grows | width: `min-w-11` on `:46`; the page-windowing fix is JS, not utilities → flag to senior | **certain** (no overflow, wraps — it's a density flaw) |

---

## Detail

### 1. High — Footer newsletter row forces horizontal page scroll at tablet widths

**Where:** `src/components/Footer.tsx:34` (`grid … md:grid-cols-3`), `:71` (`<div className="flex gap-2">`), `:77` (`className="input"`), `:84` (`className="btn shrink-0"`).

**Arithmetic.** Column width for 768 ≤ W < 1 184 (max-w-6xl not binding) is `(W − 32 page padding − 64 gaps) / 3` → **224px at 768px**. The flex row's *minimum* width is:

```
input (min-width:auto → intrinsic size, size=20 default ≈ 170–190px)
+ gap-2 (8px)
+ Subscribe button (shrink-0: px-5 40 + label ≈ 40 AR / 65 EN → 80 / 105)
= ≈ 263px (AR) / 288px (EN)   >   224px column
```

Tailwind's tracks are `repeat(3, minmax(0,1fr))` (verified: `dist/assets/index-BScstawi.css` → `.grid-cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}`), so the track stays 224 and **the row overflows the column**. Nothing clips it: `.card` has no `overflow` (`src/index.css:334-342`), the footer containers have none, and `index.css` contains no `overflow-x` rule anywhere. In RTL the newsletter is the leftmost column, so it spills **past the page's left edge** → the document gets a horizontal scrollbar; in EN mode (rightmost column) it spills right with the same result.

**Blast radius:** the overflow is `(263 − 224)` ≈ 39px at 768 (≈64px in EN), shrinking to zero as the column grows: onset at W ≈ 900 (AR) / ≈ 975 (EN). So 768, 810, 834 portrait tablets — the most common non-phone widths — are all affected.

**Fix (one class):** `Footer.tsx:77` → `className="input min-w-0"`. `min-w-0` removes the automatic minimum, so the field shrinks to ≈111–136px at 768 and the row fits; the `shrink-0` button keeps its label intact. Alternative if a 111px field feels too small: add `flex-wrap` to `:71` so Subscribe drops to its own row.

**Confidence:** the chain (un-shrinkable input + `shrink-0` button + unclipped ancestors) is **certain** from cited rules; the ~175px intrinsic input width is an estimate — browsers derive it from the `size` attribute and I could not measure it here. **Needs-visual-check:** load `/properties` at 768px and measure `footer form div` scrollWidth vs clientWidth.

---

### 2. Medium — Desktop nav switches on at 768 but the header row doesn't fit until ~1024

**Where:** `src/components/Header.tsx:56` (`hidden items-center gap-1 md:flex`), toggles `:73-76` (language `w-24` = 96 + theme 44 + menu 44 + `gap-1`×2 = **192px base, ~166px min-content**), logo `:50-53`, hamburger `:103`, mobile nav `:118`.

**Arithmetic at 768 (AR):** row inner = 736px; minus 2×12 gaps → 712px for logo + nav + toggles. Required at natural size ≈ logo 290–320 + nav ~400–430 (5 links × `px-3` + Arabic labels) + toggles 192 ≈ **900–960 > 712**. Flex shrinks all three, but each `nav-link` bottoms out at its min-content (longest word + `px-3`), so the residual deficit lands on **link text → labels wrap to two lines** (`أبحث عن أرض`, `اتصل بنا`, `الرئيسية`) inside a bar whose height is `min-h-16` (64px) — i.e. two 20px lines + `py-2` = 56px of text crammed in 64px. The logo compresses to ~2 lines at the same time. Nothing scrolls; it just looks broken.

**At ≥1024 the row fits:** required ≈ 915–975 ≤ 992 available (EN: ~975 vs 992 — tight, verify), so `lg` is the correct breakpoint, and below it the existing hamburger (`:103`) takes over.

**Fix (3 classes):**
- `Header.tsx:56` → `hidden items-center gap-1 lg:flex`
- `Header.tsx:103` → `icon-btn lg:hidden`
- `Header.tsx:118` → `… lg:hidden` on the mobile nav

This does not touch the forced `dir="rtl"` row (`:49`), the `w-24` button (`:76`), or any focus handling.

**Confidence:** the over-budget conclusion is **certain** (it holds across a ±15% error bar on my Arabic label estimates); which specific labels wrap, and whether EN also wraps at exactly 1024, **needs-visual-check**.

---

### 3. Medium — Company name's longest word overflows the logo at 320px and hits the language toggle

**Where:** `src/components/Header.tsx:50` (`Link … flex min-w-0 items-center gap-2`), `:53` (`<span>{t('site.name')}</span>`), toggle at `:76`.

**Why `min-w-0` on the Link isn't enough:** the `<span>` is itself a flex item with the default `min-width: auto`, so it refuses to shrink below its **min-content = longest word**, and it has no `overflow-wrap`, so that word can't break.

**Arithmetic at 320px:** row inner 288 − toggles min-content (70 + 44 + 44 + 8 = 166) − `gap-3` 12 = 110px for the Link; minus logo `h-8` 32 and `gap-2` 8 → **~70px of text box**. Longest words: `للإستثمار` ≈ 75–85px at 18px bold (`i18n.tsx:16`), `Development` ≈ 100–105px (`i18n.tsx:199`). The word overflows the 12px inter-item gap and paints over/behind the language button (later in DOM, so the toggle's text wins the paint order — the two labels visually collide). EN mode is the worse case. At ≥375px the text box is ~110–125px and both languages fit, so this is a 320–340px-floor issue only.

**Fix (two utilities, one line):** `Header.tsx:53` →
```tsx
<span className="min-w-0 break-words">{t('site.name')}</span>
```
`min-w-0` lets the span shrink with the Link; `break-words` (`overflow-wrap: break-word`) breaks the long word instead of spilling it. Either alone is only a partial fix: `break-words` alone leaves the span's box at min-content (spec: `break-word` does not affect min-content sizing), `min-w-0` alone still lets the word paint past the box.

**Confidence:** mechanism **certain**; the exact viewport where ink crosses into the toggle (320 vs 340) **needs-visual-check** — and check both `ar` and `en`.

---

### 4. Medium — Two link groups are under the 24px target-size minimum

**Where:** `src/components/Footer.tsx:42-46` (quick links) and `src/index.css:372-374` (`.link-arrow`, used at `src/pages/Home.tsx:59` "عرض الكل").

**Derivation (from the built CSS, so not a guess):** `--text-sm:.875rem` and `--text-sm--line-height:calc(1.25/.875)` → **20px line box**; `--spacing:.25rem`. The footer `<ul>` carries `text-sm`, the anchors are plain inline links with **no padding** → clickable height ≈ the content area, **~17–20px**. `.link-arrow` is `inline-flex … text-sm` with no vertical padding → **20px tall**, ~80px wide.

That is below WCAG 2.5.8's 24×24 AA minimum (a standalone list of links is not the "inline in a sentence" exception), and far below the standard this codebase already sets for itself — `src/index.css:376` documents `.icon-btn` as "p-2.5 + a 24px lucide icon = 44×44 touch target (WCAG 2.5.5 / HIG)". Gallery thumbnails (`Gallery.tsx:77`, 64×96), overlay buttons (`index.css:496`), the language button (`Header.tsx:76`, `min-h-11`) and pagination rows all honour 44; these two don't.

**Fix:**
- `Footer.tsx:43-46` → add `inline-block py-1.5` to each `<Link>` → 32px tall (add `py-2.5` instead if you want 40px).
- `index.css:372` → add `py-1.5` to the `.link-arrow` `@apply` → 32px.

Neither changes layout structure (the footer list gains 12px per row; `.link-arrow` sits in a `flex items-end` row at `Home.tsx:55` that can absorb it) and neither touches focus rings.

**Confidence:** **certain** — heights follow from the cited CSS; no rendering needed.

---

### 5. Medium (data-dependent) — `whitespace-pre-line` description can't break long tokens

**Where:** `src/pages/PropertyDetail.tsx:88` — `<p className="mt-3 whitespace-pre-line leading-relaxed text-ink-muted">{property.description}</p>`.

`white-space: pre-line` preserves newlines and collapses spaces, but wrapping still only happens at break opportunities: a URL, licence string or digit run with no spaces sets `min-content` to its full width and **paints past the column** → horizontal scroll. This is agent-entered content (`backend/database/seeders/` has no property seeder, so every description is real input); it only bites when such a token exists, which is why it's conditional rather than definite.

**Fix (one class):** add `break-words` to the `<p>` at `:88`.

**Confidence:** behaviour **certain** given a long token; whether any current description has one **needs-visual-check** (query the `properties` table for `description REGEXP '[^ ]{40,}'`).

Related, same root cause but currently harmless: the breadcrumb title `PropertyDetail.tsx:56` and the card/location fields already clamp (`PropertyCard.tsx:38,42` use `line-clamp-1`, whose `overflow:hidden` also gives min-width 0 — verified in dist CSS: `.line-clamp-1{…overflow:hidden}`), so those are safe.

---

### 6. Low — Tap-target sweep: everything is 36–42px, not 44

Sizes derived from `--spacing:.25rem` and `--text-sm--line-height:calc(1.25/.875)`=20px (built CSS):

| Control | Size | Cite |
|---|---|---|
| `.btn` (search / submit / subscribe) | 40px tall (`py-2.5` 10+10 + line 20, no border) | `index.css:351-352` |
| `.btn-secondary` | 42px (same + 1px borders) | `index.css:356-357` |
| `.input` / all selects | 42px (10+10+20+2) | `index.css:390-391` |
| mobile menu rows | 40px (`py-2.5` overrides `.nav-link`'s `py-2`) | `Header.tsx:129` |
| desktop nav links | 36px (20 + `py-2`×2) | `index.css:381-383` |
| pagination page numbers | ~36px wide × 44 tall (`px-3.5` 28 + digit) | `Pagination.tsx:46` |
| pagination prev/next | 40px wide × 44 tall (`px-3` 24 + 16px icon) | `Pagination.tsx:34,60` |

All pass WCAG 2.5.8 AA (24px); all miss 44 (2.5.5 AAA / HIG). Given the codebase already standardised on `min-h-11` (Pagination) and `min-h-16` (Header), these read as omissions rather than choices.

**Fix (utility-level, 4 edits):**
- `index.css:351` `.btn` `@apply` → append `min-h-11`
- `index.css:390` `.input` `@apply` → append `min-h-11`
- `Header.tsx:129` → `py-2.5` becomes `py-3` (20 + 12+12 = 44)
- `Pagination.tsx:46` → add `min-w-11` (44×44 page numbers)

`min-h-11` on `.btn` does not disturb `.btn-lg` (52px, unaffected by a minimum) or two-line button labels.

**Confidence:** **certain** — arithmetic from cited CSS. No regression risk to focus rings (`:focus-visible` outline is set globally at `index.css:189-193`).

---

### 7. Low — FilterBar stays single-column until 768 while every other form splits at 640

**Where:** `src/components/FilterBar.tsx:54` — `grid gap-3 md:grid-cols-2 lg:grid-cols-4`.

At 640–767px the user sees **eight stacked full-width fields** (search, governorate, directorate, type, min/max price, min/max size, sort = 9 cells + button row) in a card roughly 1 000px tall, while Contact/Entrust/PropertyRequest all go two-column at 640 (`Contact.tsx:44`, `Entrust.tsx:59`, `PropertyRequest.tsx:64`). Nothing breaks — it's an inconsistency plus a lot of scrolling on a tablet.

**Fix (one class):** `FilterBar.tsx:54` → `grid gap-3 sm:grid-cols-2 lg:grid-cols-4`. `sm` = 640 matches the other forms; at 640 each track is `(640−32 page −32 card −12 gap)/2 ≈ 282px`, comfortably above the input intrinsic minimum (~175px).

**Confidence:** **certain**.

---

### 8. Low — Entrust's 3-up numeric row is right on the edge at exactly 640px

**Where:** `src/pages/Entrust.tsx:146` — `grid gap-4 sm:grid-cols-3` (size / bedrooms / bathrooms).

At the `sm` edge: card content = 640 − 32 (page) − 48 (`p-6`) = 560px; three tracks + 2×16 gaps → **176px per track**, versus a `type="number"` input's intrinsic minimum (~170–190px, same `size=20` basis as finding 1). If the intrinsic value exceeds 176, the leftmost cell (RTL) pushes into the card's 24px padding — **uneven padding, no page scroll** (the card absorbs it), so this is cosmetic and borderline. At 650px+ it fits.

**Fix (one class):** `Entrust.tsx:146` → `grid gap-4 sm:grid-cols-2 lg:grid-cols-3`.

**Confidence:** **needs-visual-check** — depends entirely on the input intrinsic width I could not measure.

---

### 9. Low — Pagination renders every page number

**Where:** `src/components/Pagination.tsx:25` (`Array.from({length: meta.last_page})`) and `:30` (`flex flex-wrap justify-center`).

It wraps correctly (no overflow — `flex-wrap` is present), but at 320px only ~7 buttons fit per row: 40 pages → **6 wrapped rows ≈ 280px of pagination** below the results grid, and it grows with data. The `gap-1` rows also make the block look like a wall of chips.

**Fix:** width only, utility-level → `Pagination.tsx:46` add `min-w-11` (44×44 chips). The real fix (window to `current ± 2` with ellipses) is JS, not utilities — **flagging to the senior/reviewer as a deliberate non-fix** rather than doing it unasked.

**Confidence:** **certain** that it wraps without overflowing; the row-count estimate depends on `last_page`.

---

## Probably fine — needs visual check

Things I could not decide statically. None of them is a known break; all are "look at it once with a browser".

1. **Hero watermark at very wide screens** — `Home.tsx:28` (`absolute top-1/2 end-4 … size-56 md:size-80 md:end-10`) is positioned against the **full-bleed** section, while the hero content caps at `max-w-6xl`. At 1920+ the 10%-opacity logo sits ~400px outside the content column; at ≤480 it's 224px wide behind centred text. It cannot leak or block input — `.hero` has `overflow:hidden; isolation:isolate` (`index.css:441-449`) and the img is `pointer-events-none` with `z-[-1]`. Only the optics are in question.
2. **PropertyDetail's 4-up detail chips at 640–767** — `PropertyDetail.tsx:69` (`grid-cols-2 sm:grid-cols-4`) gives ~143px cards; content budget ≈86px after `p-3` + 20px icon, longest label ≈62px → arithmetic fits, but it's tight. Check `رقم القطعة` / `Plot number` at 640.
3. **Footer contact email/phone can't shrink** — `Footer.tsx:53-63`: the `<span class="num">` has no break opportunity inside a `flex` row (no `min-w-0`), so an email longer than ~190px would overflow its column. Seeded values are short (`backend/database/seeders/SiteSettingSeeder.php:17` → `info@example.com`, `:16` → `+962 6 000 0000`), so it's fine today; if an admin saves a long address, add `min-w-0 break-all` to the span.
4. **Header height at 320** — the full company name wraps to ~4 lines (`i18n.tsx:16`), making the sticky bar ~90–96px on a 640px-tall screen. The comment at `Header.tsx:41-48` says this is intended ("wraps instead of overflowing"), so I did not report it as a defect — but verify it doesn't feel top-heavy; `line-clamp-2` on `:53` (alongside finding 3's fix) is the one-class option if it does.
5. **Gallery thumb strip under RTL** — `Gallery.tsx:70` `overflow-x-auto` starts at the inline-start (right) under RTL, which is correct; but there's no scroll-into-view when the active index changes via the prev/next arrows, so the highlighted thumb can sit off-strip. Functional, worth one visual pass.
6. **Page-title / display scale between 480 and 767** — `.display` stays 36px until the 48rem step (`index.css:282-302`), so a 700px-wide hero heading is the same size as a 320px one. Not a break; a design taste call.

---

## Checked, no finding (so you don't re-do it)

- **Type ramp at 320** — `.display` 36 / `.page-title` 28 / `.section-title` 24 / `.heading-3` 18 / `.lede` 18 under 48rem, stepping to 52/36/30/20/20 at ≥768 (`index.css:96-101`, `:282-302`). Longest Arabic word in the hero h1 (`للإستثمار` at 36px extrabold ≈160px) fits the 288px column → wraps, never overflows. Arabic line-height override `--leading-display-rtl:1.34` (`index.css:103`, `:311-316`) prevents descender clipping.
- **Every grid collapses** — Home:93 `sm/lg`, Listings:106 `sm/lg`, Contact:44,68 `sm`, Entrust:59,83,106,146, PropertyRequest:64,88,111,140,165,188 all `sm`, Footer:34 `md`, FilterBar:54 `md/lg`, PropertyDetail:63 `lg` + :69 `sm`, Home CTA:103 `md`.
- **Flex rows that could overflow all wrap or clamp** — Home:37 (hero CTAs), Home:55 (section head), FilterBar:242 (buttons), Pagination:30, PropertyCard:45 (`flex-wrap` stats); PropertyCard:38,42 (`line-clamp-1` → `overflow:hidden` → min-width 0, verified in dist CSS).
- **Images / aspect ratios** — PropertyCard `aspect-[4/3]` + `object-cover` (`:17,:23`), Gallery `aspect-[16/9]` + `object-cover` (`:38-39`), empty gallery `aspect-[16/9]` (`:17`), logo `h-8 w-auto` with `width`/`height` attributes (`Header.tsx:52`) → no distortion, no CLS.
- **Sticky / z-index stack** — header `sticky z-40` (`Header.tsx:37`) < skip link `focus:z-50` (`App.tsx:86`); hero decor is `z-[-1]` inside `.hero`'s `isolation:isolate` so it stays behind text (`index.css:441-460`); detail sidebar `lg:sticky lg:top-24` clears the 64px bar; `scroll-padding-top: 5rem` (`index.css:172`) clears it for anchor/focus scroll. No conflicts found.
- **RTL logical properties** — `end-4`/`md:end-10` (Home:28), `start-3`/`end-3` (Gallery:51,59), `start-2` (PropertyCard:31), `focus:start-2` (App:86), `border-s`/`ps-8` + `md:border-s` divider on the CTA band (Home:113) — all correct in both directions, and the divider appears at the same breakpoint as the 2-col grid it belongs to. Header row `dir="rtl"` (Header:49) untouched per brief.
- **Very wide (>1440)** — every container is `max-w-6xl` or `max-w-2xl` + `mx-auto` (App:29,69; Home:30,54,103; Listings:64; PropertyDetail:21,26,50; Contact:37; Entrust:52; PropertyRequest:57; Footer:34) → no unbounded stretching; only the hero glows and watermark are full-bleed.
- **640–767 in-between zone** — forms split at 640, hero CTAs wrap, CTA-band divider waits for `md`, PropertyDetail is single-column (stacks below `lg`). Only FilterBar (#7) and Entrust's 3-up (#8) are awkward here.
- **Known-good per brief, not re-flagged:** viewport meta (`index.html:6`), hamburger under `md`, `min-h-16`/`min-w-0` header wrap, fixed `w-24` language button, forced `dir="rtl"` row, gallery `overflow-x-auto`, `lg:grid-cols-[1fr_360px]` stacking.

---

## Verdict

The responsive foundation is genuinely solid: the type ramp steps down properly at 320–767, every grid has a real collapse rule, all aspect-ratio media uses `object-cover`, the RTL logical-property usage is consistent and correct in both directions, and the sticky/z-index stack is clean — this is a site that was designed mobile-first rather than retrofitted. What it lacks is a pass on **flex-shrink arithmetic at the edges**: one real break (the footer newsletter's un-shrinkable input forcing horizontal page scroll across the whole 768–~975px tablet band), one cramped band (the desktop nav turning on at `md` when the row doesn't fit until `lg`), and a cluster of small-fry at the extremes — a long Arabic/English word colliding with the language toggle at the 320px floor, two link groups under the 24px target minimum, and a long tail of 40–42px controls where the codebase's own standard is 44. Nothing here needs a redesign or a dependency: nine of the nine findings are one-to-three-class edits, six of them a single utility, and the only fix that can't be expressed in Tailwind (windowing pagination) is flagged rather than smuggled in. Treat findings 1–3 as the merge-blocking set; the rest can ride along with the next UI pass. All conclusions are from reading code and the built CSS — **none of it was rendered**, so the pixel thresholds marked needs-visual-check need one browser session (320 / 768 / 1024, `ar` + `en`) to close out.
