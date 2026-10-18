# Handoff — accessibility-specialist → frontend-engineer

**Task:** Audit the new Arabic RTL React frontend against WCAG 2.2 AA, read-only, findings written to `audits/`.
**State:** `done` (audit) — no code changed, by instruction.

## Changed

None. Read-only review; every file was opened for reading only.

| File | Change |
|---|---|
| `audits/2026-10-05-accessibility-specialist-frontend.md` | *(new)* the audit — 17 findings, ranked, with `file:line` for each |

## Verified

Audit method, so the next reader can tell thorough from skipped:

```
$ find /home/admin/AGY/randestate/frontend -path '*/node_modules' -prune -o -type f \( -name '*.tsx' -o -name '*.ts' -o -name '*.css' -o -name '*.html' \) -print
→ 17 files, all read in full (1654 lines by wc -l)

$ grep -rn "document.title\|useTitle\|<title" src/
none                                                    # → finding 4 (2.4.2)

$ grep -rn -E 'tabIndex|onKeyDown|autoFocus|skip|focus\(\)' --include=*.tsx src/
(nothing)                                               # → findings 7, 10 (no skip link, no arrow keys, no focus moves)

$ grep -rn 'autoComplete' src/
src/pages/{Contact,PropertyRequest,Entrust}.tsx … 12 hits
   ← src/components/Footer.tsx absent                  # → finding 5 (1.3.5)

$ grep -o -- '--color-stone-400:[^;]*' dist/assets/*.css
--color-stone-400:oklch(70.9% .01 56.259)               # → finding 3, resolved to #a6a09b = 2.59:1

$ grep -o '\.input:focus[^}]*}' dist/assets/*.css
.input:focus{border-color:var(--color-brand-600); …}
.input:focus{--tw-outline-style:none;outline-style:none}   # → finding 17

$ grep -o 'scroll-padding[^;}]*\|scroll-margin[^;}]*' dist/assets/*.css
(returns nothing)                                       # → finding 13 (2.4.11)

$ node -e "…Intl.NumberFormat('ar-JO').format(1234567)+' د.أ'…"
price string => ١٬٢٣٤٬٥٦٧ د.أ                          # → finding 15 input data

$ npx --no-install @axe-core/cli --version
npm error npx canceled due to missing packages and no YES option
$ ls node_modules/.bin
jiti nanoid rolldown tsc vite                           # → no scanner, no browser: stated in the audit
```

Contrast: 23 ratios computed with an okLCH→sRGB→WCAG-luminance script; the converter was validated against Tailwind v4's published `red-500` (`oklch(63.7% .237 25.331)` → `#fb2c36` ✓). Full output is quoted in finding 3 of the audit.

## Not done / do not redo

**Deliberately not done:**
- **No code was written or edited** — the task was read-only. All 17 findings are open.
- **No automated scanner and no browser** — nothing is installed in this environment and installing one needs a decision from you, not me. Don't read the absence of scanner output as a clean scan.
- **No keyboard walk, no NVDA/VoiceOver pass, no 320px/200%-zoom check.** The audit's final section lists exactly which findings are still waiting on those.
- The audit does **not** claim conformance, only reports defects against WCAG 2.2 AA as read from source.

**Do not redo:**
- **RTL icon direction is already correct.** Pagination and gallery chevrons are the right way round for RTL — don't "fix" them. Only `PropertyDetail.tsx:20` uses a back-arrow pointing the wrong way, and it's `aria-hidden`, so it's cosmetic (Observation 3).
- **Labels, alt text, landmarks, `aria-hidden` on icons, `aria-expanded`, `aria-current`, target sizes (2.5.8)** all checked and passing — the audit's "Checks performed and passed" section lists them with citations so you don't re-audit them.
- **Don't touch `.num` on `input[type=number|email|tel]`** — that LTR isolate is correct. Finding 15 is only about the *formatted price/area strings* that embed an Arabic unit inside the isolate.
- **Don't silence a finding to clear it.** Finding 1's fix is to focus/announce the error; removing `aria-describedby` or suppressing the message would make it worse.

**Suggested order** (shared-primitive fixes first, they clear several call sites each):
1. `LeadForm.tsx` → findings 1 and 6 (focus management) — fixes 3 forms at once.
2. `index.css` → findings 3 (placeholder colour), 8 (input border), 17 (delete `focus:outline-none`).
3. `App.tsx` → findings 7 (skip link) and 11 (focus on route change).
4. `Footer.tsx` → findings 2 and 5.
5. `index.html` / title effect → finding 4.
6. `Pagination.tsx` (12), `Gallery.tsx` (10), `Header.tsx` (14), page headings (9), `PropertyDetail`/`Listings` (13, 15, 16).

## Evidence

Every claim above is backed by a command in *Verified* or by a `file:line` citation in `audits/2026-10-05-accessibility-specialist-frontend.md`. The bidi-order claim (finding 15) is derived from the Unicode bidirectional algorithm, **not** from a rendered browser — that one needs visual confirmation before it is fixed.

**Open questions for frontend-engineer:**
1. Finding 10: drop the `tablist`/`tab` roles, or implement the full tabs pattern? The audit recommends dropping them — confirm that's acceptable to you before it changes.
2. Finding 1: focus-first-invalid vs. an error-summary block. Either satisfies 3.3.1; the summary is better for long forms, focus is a smaller diff.
3. Finding 9 needs a product call: is the property title on `PropertyDetail` the page `h1`, or does the page get a hidden `h1`? Audit recommends making the property title the `h1`.
