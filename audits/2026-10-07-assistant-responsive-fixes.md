# Responsive fix round — assistant (findings 1–8 of the frontend-engineer audit)

Implements `2026-10-07-frontend-engineer-responsive-audit.md` (moved into this
folder from `AGY/audits/`, where the specialist wrote it — two older stray
reports were relocated alongside it). I did the editing; the audit's arithmetic
was the triage list, and every claim below was re-verified against the built
output by me.

## Changed

| # | Finding (severity) | File:line | Change |
|---|---|---|---|
| 1 | Newsletter row forces horizontal page scroll at 768–975px (High) | `Footer.tsx:84` | `className="input min-w-0"` — removes the input's automatic ~175px minimum so it shrinks inside the 224px footer column; `shrink-0` button keeps its label |
| 2 | Desktop nav turns on at `md` but the row doesn't fit until `lg` (Med) | `Header.tsx:60,107,122` | `md:flex`→`lg:flex` (nav), `md:hidden`→`lg:hidden` (hamburger + mobile panel) — 768–1023px now uses the hamburger instead of wrapping labels inside the 64px bar |
| 3 | Company name's longest word overflows at 320px into the toggle (Med) | `Header.tsx:53-56` | `<span className="min-w-0 break-words">` — both utilities needed (per audit §3: `break-words` alone doesn't affect min-content sizing) |
| 4 | Footer quick links + `.link-arrow` under the 24px target minimum (Med) | `Footer.tsx:42-51`, `index.css:375` | `inline-block py-1.5` on the four links (17-20px → 32px), `py-1.5` on `.link-arrow` |
| 5 | Long token in description → horizontal scroll (Med, data-dep.) | `PropertyDetail.tsx:90` | `break-words` on the `whitespace-pre-line` `<p>` |
| 6 | Controls at 36–42px where the codebase standard is 44 (Low) | `index.css:351,357,393`; `Header.tsx:133-135`; `Pagination.tsx:46` | `min-h-11` appended to `.btn`, `.input` **and `.btn-secondary`** (the audit's fix list named only `.btn`, but `.btn-secondary` sits at 42px — without it, paired buttons would render 44 vs 42); mobile nav rows `py-2.5`→`py-3`; page numbers get `min-w-11` (36→44 wide) |
| 7 | FilterBar stays 1-column until 768 while every other form splits at 640 (Low) | `FilterBar.tsx:54` | `md:grid-cols-2`→`sm:grid-cols-2` |
| 8 | Entrust's 3-up numeric row tight at exactly 640 (Low) | `Entrust.tsx:146` | `sm:grid-cols-3`→`sm:grid-cols-2 lg:grid-cols-3` |

Two of my own edits were caught and corrected during verification: a JSX
comment placed between attributes (`tsc` error TS1005 — moved above the
element) and Arabic script inside a `Header.tsx` comment, which would have
broken the project's "no Arabic outside `i18n.tsx`" machine check (reworded).

## Not done, deliberately

- **Finding 9 (pagination renders every page number)** — wraps without
  overflowing, so it's a density flaw, not a break. The real fix (window to
  `current ± 2` with ellipses) is JS, which the audit explicitly flagged
  rather than implemented. **Open decision.**
- The audit's six "probably fine — needs visual check" items (hero watermark
  optics at 1920+, detail chips at 640, footer contact overflow under long
  admin-entered emails, header height at 320, gallery scroll-into-view under
  RTL, `.display` size taste between 480–767) — all left as-is.
- A long admin-entered email in the footer (`Footer.tsx:53-63`) still can't
  shrink; seeded values are short. One-class fix (`min-w-0 break-all`) noted
  in the audit if it ever bites.

## Verified

```console
$ npx tsc --noEmit        # clean (after the two self-corrections above)
$ npm run build           # ✓ built in 844ms
$ grep -rnP "[\x{0600}-\x{06FF}]" src | grep -v i18n   # empty — invariant holds
```

Built artifacts (`dist/assets/`): `.btn`, `.btn-secondary`, `.input` all carry
`min-height:calc(var(--spacing) * 11)` = 44px; `.link-arrow` has
`padding-block:calc(var(--spacing) * 1.5)`; `.min-w-11` and `.break-words`
rules present; JS bundle contains every changed class string
(`gap-1 lg:flex`, `icon-btn lg:hidden`, `px-4 py-2 lg:hidden`,
`min-w-0 break-words`, `input min-w-0`, four × `inline-block py-1.5`,
two × `block py-3`, `gap-3 sm:grid-cols-2 lg:grid-cols-4`,
`gap-4 sm:grid-cols-2 lg:grid-cols-3`, `break-words whitespace-pre-line`,
`min-h-11 min-w-11`); zero `md:flex` leftovers.

## Not verified

**No browser, no renderer on this box — none of this was rendered.** Trigger
widths come from the audit's CSS arithmetic (768 / 1024 / 320px), not
observation. One browser pass at 320 / 768 / 1024 / 1440 in both `ar` and `en`
closes out the audit's `needs-visual-check` labels. Backend untouched;
nothing committed.
