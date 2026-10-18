# Handoff — data-engineer → devops-engineer

**Task:** D3 (demo images production vs demo-only) was deferred in `audits/2026-10-14-fix-plan.md:13` pending the data-engineer's recommendation. The decision is made and written up; the build-side implementation is yours.
**State:** `partial` — decision `done`, code changes `not started` (this was a read-only review, and the exclusion belongs to the deploy pipeline you own).

## Changed

No code edited. One artifact:

| File | Change |
|---|---|
| `audits/2026-10-15-data-engineer-demo-images.md` | new — D3 decision (DEMO-ONLY), WebP migration path, data-integrity findings F1–F5, ordered steps |

## Verified

The decision rests on these checks (commands + real output in the report's Evidence section):

- **Only the seeder references `/properties/*` paths** (`grep -rn 'properties/p'` → `PropertySeeder.php:19,124,125` + audit docs). Real listings upload to `backend/public/storage/properties/` via Filament (`PropertyForm.php:256-257`), 11 real files present (1.6 MB).
- **Every build ships the demo images:** `ls frontend/dist/properties | wc -l` → `72`, `du -sh` → `2.9M`; `vite.config.js` has no publicDir filtering.
- **Seeded rows render as broken `<img>` on 404**, not the 🏞️ fallback (`PropertyCard.jsx:19-29` — fallback only when `image` is null).
- **Production MySQL exists** (`backend/.env`: `DB_CONNECTION=mysql`, `DB_DATABASE=randestate`; `audits/2026-10-13-handoff-assistant-to-devops-engineer.md:9-10`), but is unreachable from this box (`ERROR 2002`), so whether production carries the ≤10 demo rows is **unverified**.
- **No deploy pipeline exists** (no Dockerfile/compose/`.github/` anywhere in the repo) — the exclusion is a spec for the pipeline you build, not a one-line config change today.

## Not done / do not redo

**Deliberately not done:**
- **Excluding `dist/properties` from the production artifact** (fix-plan 3.3). Recommendation: a `closeBundle` hook in `frontend/vite.config.js` deleting `dist/properties`, or exclusion in the deploy copy step — your call. It must ship together with the production-seeding rule below, or 10 seeded land listings show broken images (`PropertyCard.jsx:19-29`).
- **Making production deploys skip demo seeders.** Production should run migrations + `AdminUserSeeder`, never full `DatabaseSeeder` (which calls `PropertySeeder`, `DatabaseSeeder.php:23`). This is the policy half of D3.
- **The generator→WebP change and the jpg→webp swap** (`scripts/generate_demo_images.py:174-175`, 72 files, plus a `db:seed --class=PropertySeeder` re-run on seeded envs). Small, but it's the data-layer change I was asked only to specify — steps 1–4 of the report. Say the word and I'll do it.
- **Checking production for demo rows:** operator must run `SELECT COUNT(*) FROM properties WHERE image LIKE '/properties/%';` against production MySQL (expect ≤10, possibly 0). If > 0, decide: unpublish/delete those fixtures, or accept broken thumbs until the re-seed.

**Do not redo:**
- **Do not convert images in the build step or on upload.** The generator is the single source (deterministic, `generate_demo_images.py:78,123`); and the real upload path already accepts WebP natively (`ImageUpload.php:20-25`), so there is nothing to add there.
- **Do not drop the 42 building images (p1–p14) from the generator** — the seeder intentionally keeps their numbering so land stays at p15–p24 (`PropertySeeder.php:73-77`). They're unreferenced, but after the WebP swap the whole set is ~1 MB; keeping them is free.
- **Do not start `srcset`/`sizes`** (fix-plan 3.2) — that's D2, parked with api-designer, and the format change doesn't settle it.

**Open questions for devops-engineer:**
- When a pipeline exists, which environment is "production" vs "demo/staging"? Demo/staging must keep `properties/` because they seed; production must exclude it. The report assumes that split.
- Does the production deploy currently run `db:seed` at all? If yes, that's the root of F3 and worth removing regardless of D3.

## Evidence

- Full decision, findings F1–F5, evidence citations, and ordered steps: `audits/2026-10-15-data-engineer-demo-images.md`.
- Highest-risk item you inherit: production may carry demo rows pointing at excluded files (F3) — count query above; MySQL unreachable from my box (`ERROR 2002`), so it must be checked from an environment with DB access.
