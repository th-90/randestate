# Handoff — perf-engineer → data-engineer

**Task:** Audit `/home/admin/AGY/randestate/frontend` for performance/cost over-engineering (asked by the user). The audit is read-only, so the one finding that crosses into the data layer is handed off rather than fixed.
**State:** `partial` — the audit is `done`; the image-pipeline fix is `not started` (out of the read-only scope).

## Changed

None. This was a read-only audit; no file was edited. The report is the only artifact:

| File | Change |
|---|---|
| `audits/2026-10-14-perf-engineer-frontend-cost.md` | new — full audit report |

## Verified

The finding is that 72 demo JPEGs (2,909,044 B total, avg 40,403 B, all 960×720) ship in every frontend build, and that WebP at the same dimensions is ~65% smaller. Commands and real output:

```
$ du -sh frontend/public/properties
2.9M	frontend/public/properties

$ ls frontend/public/properties | wc -l
72

$ identify -format "%f %wx%h %b\n" frontend/public/properties/*.jpg | head -3
p10-1.jpg 960x720 47244B
p10-2.jpg 960x720 48443B
p10-3.jpg 960x720 54647B

$ convert p1-1.jpg -quality 80 /tmp/opencode/imgtest/p1-1.webp && stat -c%s /tmp/opencode/imgtest/p1-1.webp
15694        # from 48311 B — 67.5% smaller

$ convert p1-1.jpg -resize 480x -quality 80 /tmp/opencode/imgtest/p1-1-480.webp && stat -c%s /tmp/opencode/imgtest/p1-1-480.webp
8490         # 82.4% smaller

$ convert p2-3.jpg -quality 80 /tmp/opencode/imgtest/p2-3.webp && stat -c%s /tmp/opencode/imgtest/p2-3.webp
24232        # from 68475 B — 64.6% smaller

$ convert p14-3.jpg -quality 80 /tmp/opencode/imgtest/p14-3.webp && stat -c%s /tmp/opencode/imgtest/p14-3.webp
23290        # from 64842 B — 64.1% smaller
```

The generator and the consumer of these paths:

```
$ grep -n 'img.save' scripts/generate_demo_images.py
175:            img.save(path, "JPEG", quality=82, optimize=True)

$ grep -n 'properties/p' backend/database/seeders/PropertySeeder.php
124:                    'image' => "/properties/p{$n}-1.jpg",
125:                    'images' => ["/properties/p{$n}-2.jpg", "/properties/p{$n}-3.jpg"],
```

## Not done / do not redo

**Deliberately not done:**
- **The fix itself.** The audit was explicitly read-only ("Do not edit files"). The change is one line in the generator plus two seeder paths plus a regenerate — small, but it is a data-layer change and belongs to you.
- **The `srcset`/`sizes` markup** in `PropertyCard.jsx:31-36` and `Gallery.jsx:39,82`. That is `frontend-engineer`, and it depends on a decision you or `api-designer` make: does the API return one URL per image (frontend derives the `-480` name) or a variant map (contract change)? Do not add `srcset` until that is settled — a `srcset` pointing at files that do not exist is worse than no `srcset`.
- **Excluding `public/properties` from the production build.** If production listings use Filament uploads (`backend/public/storage/properties/` exists and is populated), the 2.9 MB of demo images is dead weight and should be excluded at deploy time — that is `devops-engineer`, not you.

**Do not redo:**
- **Do not "optimize" the Intl formatter cache in `frontend/src/lib/format.js:11-23`.** The 2026-10-14 senior-dev audit (#6) called it premature and claimed `JSON.stringify` costs more than constructing the formatter. I measured it: cached = 1,068 ns/call, inline `new Intl.NumberFormat` = 33,456 ns/call, key build = 192 ns/call. The cache is a **31× win**; removing it would be a regression. This is recorded in the report's "Checked" section.
- **Do not chase the `react-router/dist/development/` path.** It looks like a production misconfiguration but Vite replaces `process.env.NODE_ENV` and DCEs the dev branches — the bundle has zero `process.env.NODE_ENV` references and no dev-warning strings. No cost, no action.
- **The images are flat vector art** (gradients, rectangles, ellipses — `generate_demo_images.py:50-162`), not photographs. That is why WebP wins so hard and why PNG-8 is also worth testing. Do not assume a photographic pipeline (e.g. aggressive chroma subsampling tuning) is the right tool.

**Open questions for data-engineer:**
- Are the `frontend/public/properties/` demo images used in production, or only in local/demo seeding? The answer decides between "convert to WebP" and "exclude from the build". I could not determine this from the frontend alone — `PropertySeeder.php` seeds them, but `backend/public/storage/properties/` also holds real uploads.
- If converting: do you want to keep the `.jpg` filenames (serve WebP bytes under a `.jpg` name — bad for content-type) or rename to `.webp` and update the seeder + any already-seeded DB rows? The latter is correct but needs a data migration for existing rows.

## Evidence

- Image totals and dimensions: `du -sh frontend/public/properties` → `2.9M`; `identify` over all 72 files → all `960x720`, sizes 22,584–68,475 B.
- WebP conversion ratios: the `convert`/`stat` commands above.
- Generator: `scripts/generate_demo_images.py:175` (`img.save(path, "JPEG", quality=82, optimize=True)`); the scenes are drawn with `ImageDraw` rectangles/ellipses/gradients at `:50-162`.
- Seeder paths: `backend/database/seeders/PropertySeeder.php:124-125`; the comment at `:19-20` says the numbering mirrors the generator.
- Path pass-through (why `/properties/...` is served from the frontend, not storage): `backend/app/Models/Property.php:105` — paths starting with `/` are returned untouched.
- Per-page image weight: 12 cards per listings page (`frontend/src/pages/Listings.jsx:126-130`), one image each (`frontend/src/components/PropertyCard.jsx:31-36`), avg 40,403 B → ~480 kB/page.
- Full audit: `audits/2026-10-14-perf-engineer-frontend-cost.md`.
