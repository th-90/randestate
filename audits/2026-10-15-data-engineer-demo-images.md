# D3 decision — demo images: production vs demo-only, and the WebP path

**Agent:** data-engineer · **Date:** 2026-10-15 · **Mode:** read-only (no code edited)
**Scope:** `scripts/generate_demo_images.py`, `backend/database/seeders/PropertySeeder.php`,
`frontend/public/properties/` (72 jpg, 2.9 MB), build/deploy surfaces.
**Asks:** `audits/2026-10-14-fix-plan.md:13` (D3, deferred pending this recommendation).

## Decision

**D3 = DEMO-ONLY. The 72 demo images do not ship to production.** They stay in the
repo (committed, in WebP) for dev/demo seeding; the production build excludes
`dist/properties/`; production must not run `PropertySeeder`. Conversion to WebP
happens **in the generator**, not a build step and not on-upload.

## Summary

| # | Severity | Finding | Location |
|---|----------|---------|----------|
| F1 | **High** | The images are not under version control at all (repo has **zero commits**), yet the seeder docblock claims they are "committed under frontend/public". Any fresh checkout seeds paths that 404. | `git log` → `fatal: … no commits yet`; `backend/database/seeders/PropertySeeder.php:20-21` |
| F2 | **Med** | Only **30 of 72** files are referenced by any code; the other **42 files (2.2 MB)** are dead weight today. The seeder skips building listings, but the generator still writes their images. | `backend/database/seeders/PropertySeeder.php:75-77` vs `scripts/generate_demo_images.py:22-36` |
| F3 | **Med** | Production MySQL exists (`randestate`), and `DatabaseSeeder` runs `PropertySeeder`, so production likely carries 10 demo land rows pointing at `/properties/p15–p24-*.jpg`. Excluding the files from the build without cleaning those rows breaks 10 listings. **Could not verify — MySQL not running on this box.** | `backend/database/seeders/DatabaseSeeder.php:23`; `audits/2026-10-13-handoff-assistant-to-devops-engineer.md:9-10` |
| F4 | **Low** | A missing image renders a broken `<img>`, not the 🏞️ placeholder — the fallback only fires when `image` is `null`, never on 404. Exclusion and row-cleanup must ship together or the breakage is visible. | `frontend/src/components/PropertyCard.jsx:19-29`, `frontend/src/components/Gallery.jsx:15-21` |
| F5 | **Low** | No deploy pipeline exists yet (no Dockerfile/compose/CI anywhere), so "exclude from the production build" is a spec for the future pipeline, not a config change to make today. | repo-wide `ls`: no `Dockerfile`, `docker-compose.yml`, or `.github/` |

## Answers to the three questions

### 1. Demo-only or ship? What breaks either way?

**Demo-only.** Reasons, all verified:

- **Real listings have their own pipeline.** Filament uploads go to the `public`
  disk, directory `properties` — i.e. `backend/public/storage/properties/`, which
  holds 11 real uploads (1.6 MB, Filament-style ULID names)
  (`backend/app/Filament/Resources/Properties/Schemas/PropertyForm.php:256-257`;
  `ls backend/public/storage/properties | wc -l` → `11`). The two namespaces
  (`/properties/*` from the frontend origin vs `/storage/properties/*` from the
  backend origin) are disjoint; nothing on a production listing needs
  `/properties/*`.
- **The demo art is placeholder quality by design** — synthetic flat-vector
  scenes captioned `RAND · LAND 15` (`scripts/generate_demo_images.py:50-162,118,161`).
  It is scaffolding for a seeded demo, not content for a public listing.
- **The seeder itself is demo infrastructure.** Its docblock says "Demo listings
  for a fresh install" (`PropertySeeder.php:12-15`); production should run
  migrations + admin user, not demo fixtures.

What breaks either way:

- **If excluded while a DB still has seeded rows:** the 10 land listings whose
  `image` is `/properties/p15–p24-*.jpg` return 404 → broken `<img>` with alt
  text, not the emoji fallback (`PropertyCard.jsx:19-29`). Cosmetic, visible, not
  fatal.
- **If shipped:** ~2.9 MB of JPEGs (→ ~1 MB after WebP) in every production
  asset bundle, served to every visitor, depicting fake listings that shouldn't
  be public. `frontend/dist/properties` currently holds all 72 files at 2.9 MB
  (`ls frontend/dist/properties | wc -l` → `72`; `du -sh` → `2.9M`) — Vite copies
  `public/` verbatim into every build.

What references the demo paths: **only the seeder.** `grep -rn 'properties/p'`
across the repo hits `PropertySeeder.php:19,124,125` and audit docs — no
frontend hardcode, no test, no factory (`PropertyFactory.php:31-32` sets
`image => null`).

### 2. WebP migration path

**Convert in the generator.** Change `scripts/generate_demo_images.py:174-175`
from `f"p{idx}-{variant}.jpg"` + `img.save(path, "JPEG", quality=82, optimize=True)`
to `.webp` + `img.save(path, "WEBP", quality=82, method=6)`, regenerate, verify,
then delete the 72 `.jpg` files. Why the generator and nowhere else:

- It is the single source of these assets and is deterministic (per-listing RNG
  seeds at `generate_demo_images.py:78,123`), so regeneration is free and stable.
- A build-step converter would re-encode committed binaries every build or keep
  two formats in the tree — a second source of truth for no benefit.
- On-upload conversion is not needed anywhere: demo images are never uploaded,
  and the real upload path **already accepts WebP** (and AVIF) via the MIME
  allow-list, with the extension derived from sniffed content
  (`backend/app/Support/ImageUpload.php:20-25`).

Verified on this box: Pillow can write WebP —
`python3 -c "from PIL import features; print(features.check('webp'))"` → `True`;
a 960×720 test image saved at q82/method6 → 1,318 bytes. Combined with the
perf-engineer's measured 64–68% JPEG→WebP ratios on real files
(`audits/2026-10-14-handoff-perf-engineer-to-data-engineer.md:30-40`), the new
committed set should land near **1 MB total** (from 2.9 MB).

**The existing 72 files:** regenerate as 72 `.webp`, then `rm` the `.jpg`s. They
have **no git history** (zero commits — F1), so the working tree is their only
copy; the recovery path is "revert the one generator line and re-run". Order:
commit first (or accept that revert+regenerate is the only undo), regenerate,
spot-check with `identify`, delete jpgs, commit the webp set. **Committing the
webp set is deliberate** — these are small deterministic fixtures, and F1 shows
that not committing them is how a seeded environment ends up 404ing.

**Existing DB rows:** no hand-written migration. The seeder is idempotent,
keyed on `title`, and rewrites `image`/`images` on every run
(`PropertySeeder.php:114-125`), so re-running
`php artisan db:seed --class=PropertySeeder` on any seeded environment converts
`.jpg` → `.webp` paths in place. **Caveat:** `updateOrCreate` overwrites every
column in its values array, so any admin edits to those demo rows are clobbered.
For an environment where edits must survive, use the scoped UPDATE after a count
check (est. row count: **≤10 per seeded DB; likely 0 in production**):

```sql
SELECT COUNT(*) FROM properties WHERE image LIKE '/properties/%';   -- expect ≤10
UPDATE properties
  SET image = REPLACE(image, '.jpg', '.webp')
WHERE image LIKE '/properties/%';
```

The `images` **JSON** column (`2026_10_01_000400_create_properties_table.php:25`)
is not safely rewritten by a text `REPLACE` — for rows with gallery images,
prefer the seeder re-run, or a tiny app-level pass. Recoverable: the old paths
are known constants (`p{n}-1.jpg` etc.), and a backup precedes any UPDATE.

**Explicitly not in this migration:** `srcset`/`sizes` (fix-plan 3.2) stays
parked with api-designer under D2 — converting format doesn't settle the
"one URL, frontend derives variants vs variant map" contract question, and a
`srcset` naming files that don't exist is worse than none
(`audits/2026-10-14-handoff-perf-engineer-to-data-engineer.md:58`).

### 3. Data-integrity concerns with the seeder's image paths

- **F1 (the real one): the "files are committed" guarantee is false.** The repo
  has zero commits (`git -C randestate log` → `fatal: your current branch
  'master' does not have any commits yet`; `git ls-files` → `0` files), yet
  `PropertySeeder.php:20-21` tells maintainers the files live under
  `frontend/public` in the repo. A fresh clone seeds 10 listings pointing at
  files that don't exist, and F4 shows the frontend renders that as a broken
  image. Fixing F1 (commit the webp set) closes this.
- **The seeder trusts the filesystem unconditionally** — no existence check
  before writing paths (`PropertySeeder.php:124-125`). `image` is nullable
  (`2026_10_01_000400:24`) but the seeder never writes null, so "no images"
  isn't representable in seeded data. Acceptable for a demo seeder *once the
  files are committed*; do not add a guard — that would mask a broken checkout.
- **Production row state is unverified (F3).** MySQL is down on this box
  (`mysql -e …` → `ERROR 2002 (HY000): Can't connect … mysqld.sock`), so I
  cannot tell whether production ran `DatabaseSeeder`. Operator check before
  excluding the files from any production deploy: the count query above. If it
  returns 0, exclusion is safe immediately; if it returns 10, unpublish or
  delete those demo rows (they are fixtures; flag before deleting) or accept
  broken thumbnails on 10 listings.
- **The 42 unreferenced building images (F2)** are integrity-adjacent: the
  generator draws 24 listings × 3 variants but the seeder lands only land
  listings 15–24 (`PropertySeeder.php:72-77`). Recommendation: **keep generating
  all 72** — the seeder docblock documents that buildings "stay in LISTINGS so
  the land entries keep their image numbering" (`:73-74`), the webp set is ~1 MB,
  and dropping 42 slots from the generator would silently shift numbering if
  buildings are ever re-enabled. The cost is local disk only.

## Concrete steps (ordered; no code edited by this review)

1. **Commit the current tree** (or at minimum `frontend/public/properties/`) —
   recovery point before the format swap. *Owner: user/assistant.*
2. **Generator:** `generate_demo_images.py:174-175` → `.webp`, `img.save(path,
   "WEBP", quality=82, method=6)`. Run `python3 scripts/generate_demo_images.py`;
   verify `ls frontend/public/properties | wc -l` → 72, all `.webp`, and
   `identify` reports 960×720 on a sample. *Owner: data-engineer/backend-engineer.*
3. **Delete the 72 `.jpg` files**; commit the 72 `.webp` files (deliberate
   binary commit — F1). *Owner: data-engineer.*
4. **Any seeded environment (incl. production if the count > 0):** re-run
   `php artisan db:seed --class=PropertySeeder` (accepts clobbering demo rows),
   or the scoped UPDATE above for `image` + a JSON-aware pass for `images`.
   *Owner: operator/backend-engineer.*
5. **Build exclusion (fix-plan 3.3):** when a deploy pipeline exists, exclude
   `dist/properties` from the production artifact (a `closeBundle` hook in
   `frontend/vite.config.js` deleting `dist/properties`, or exclusion in the
   deploy copy step — devops' choice), **and** make production deploys run
   migrations + `AdminUserSeeder` only, never `PropertySeeder`/full
   `DatabaseSeeder`. Demo/staging keep the files. *Owner: devops-engineer —
   handed off in `2026-10-15-handoff-data-engineer-to-devops-engineer.md`.*
6. **Leave parked:** `srcset`/`sizes` (D2, api-designer); on-upload WebP
   conversion (admins can already upload WebP — nothing to do).

## Evidence

- Seeder skip + image writes: `backend/database/seeders/PropertySeeder.php:72-77`
  (`if ($row['kind'] !== 'land') { continue; }`), `:114-125`
  (`updateOrCreate`, `/properties/p{$n}-1.jpg`, `.jpg` gallery).
- Only consumer of demo paths: `grep -rn 'properties/p' …` → seeder lines
  19/124/125 + audit docs; `PropertyResource.php:30-31` exposes
  `image_url`/`galleryUrls()`; pass-through of `/`-prefixed paths:
  `backend/app/Models/Property.php:99-110`.
- Real-upload namespace: `PropertyForm.php:251-278` (disk `public`, directory
  `properties`); 11 files / 1.6 MB present:
  `ls backend/public/storage/properties | wc -l` → `11`, `du -sh` → `1.6M`.
- Upload mimes already include WebP/AVIF: `backend/app/Support/ImageUpload.php:20-25`.
- WebP writable here: `python3 -c "from PIL import features; …"` → `True`; test
  save → 1,318 bytes. Perf-engineer's ratios: `audits/…-handoff-perf-engineer-to-data-engineer.md:30-40`
  (64.1–67.5% smaller at q80, same dimensions).
- Build ships everything in `public/`: `ls frontend/dist/properties | wc -l` →
  `72`, `du -sh` → `2.9M`; `frontend/vite.config.js:20-28` has no publicDir
  filtering; Vite copies `publicDir` verbatim (observed via `dist/`).
- Broken-image-on-404: `frontend/src/components/PropertyCard.jsx:19-29`,
  `frontend/src/components/Gallery.jsx:15-21` (fallback only on empty list).
- Zero git commits: `git -C /home/admin/AGY/randestate log` →
  `fatal: your current branch 'master' does not have any commits yet`;
  `git ls-files | wc -l` → `0`. Seeder's contrary claim: `PropertySeeder.php:20-21`.
- Seeder is idempotent: `PropertySeeder.php:114` (`updateOrCreate(['title' => …])`),
  docblock `:17-18` ("idempotent (keyed on title, a re-seed updates in place)").
- MySQL unavailable on this box: `mysql -N -e "USE randestate; …"` →
  `ERROR 2002 (HY000): Can't connect to local MySQL server through socket`.
- Production DB exists: `audits/2026-10-13-handoff-assistant-to-devops-engineer.md:9-10`
  ("partial for a live production database"); `backend/.env` → `DB_CONNECTION=mysql`,
  `DB_DATABASE=randestate`.
- No deploy pipeline: `ls` for `Dockerfile`/`docker-compose.yml`/`.github/` at
  repo root, backend, frontend → all "No such file or directory".
- Schema: `image` nullable string, `images` nullable JSON —
  `backend/database/migrations/2026_10_01_000400_create_properties_table.php:24-25`.
