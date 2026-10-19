# Assistant — `image_variants` implemented (D2 backend half)

**Date:** 2026-10-18 · **Agent:** assistant · **Scope:** backend field + demo `-480` generation
**Asks:** item 1 of the queue (`2026-10-15-handoff-api-designer-to-backend-engineer.md`).
**Owner's call applied:** no real-data work for now — the GD upload hook is **not** built; real
uploads get an empty map (clean fallback) until real data lands.

## Decision taken

**Option (i) — derive by path convention, no migration.** The owner deferred real uploads, so
the JSON column + seeder + upload hook (option ii) can wait; the contract is identical either way
(`2026-10-15-api-designer-responsive-images.md:221-231`).

## What changed

| File | Change |
|---|---|
| `backend/app/Models/Property.php` | New `imageVariants()` — for each exact public URL (`image_url` + `galleryUrls()`), if it matches `/properties/p{n}-{v}.{ext}` emit `{"480": "-480" sibling, "960": original}`; anything else omitted |
| `backend/app/Http/Resources/PropertyResource.php:32-34` | New additive field `image_variants`, cast to `(object)` so an empty map serialises as `{}`, never `[]` |
| `scripts/generate_demo_images.py` | Each base image now also writes its `p{n}-{v}-480.jpg` sibling (960×720 → 480×360, LANCZOS) **in the same loop** — that co-generation is the existence guarantee; no runtime filesystem check (deliberate, see ceiling) |
| `backend/tests/Feature/PropertyApiTest.php` | +2 tests: exact-key map for demo paths; empty-object typing for ULID uploads |
| `frontend/public/properties/` | 72 new `-480.jpg` files (dir 2.9 MB → 4.3 MB; demo-only per D3, never ships to production once the exclusion exists) |

## Verified

- `vendor/bin/pint --dirty` → passed.
- `php artisan test --compact` → **168/168, 552 assertions** (PropertyApiTest 32/32 incl. the 2 new).
- Observed on the live seeded rows (was "a specification, not an observed response"):
  - property 15 → `image_variants` = the exact contract JSON (all three gallery keys, `480`/`960`);
  - property 26 (real ULID upload) → `image_variants` = `{}` (type object).
- Generator output: 144 files, sample dims 960×720 + 480×360.

## Not done / deliberately deferred

- **Frontend `srcset`/`sizes` markup** (fix-plan 3.2 / Batch D) — field exists now; that markup is
  the next rung and was not asked for.
- **Real-upload variants (GD hook)** — owner: later, with real data.
- **WebP swap (D3 steps 2–4)** — still with data-engineer/devops; the map is format-agnostic, and
  the generator change above will carry `-480` through the format swap automatically.
- **No code-reviewer pass** on this diff (additive field, contract-tested, suite green) — flagging
  the omission rather than implying a review happened.

## Ceiling (ponytail note)

Derivation trusts the generator invariant (base + `-480` written together). If a checkout has base
images without siblings, the map would name a missing file — same failure class as today's missing
base image (F4, `2026-10-15-data-engineer-demo-images.md`). Upgrade path when real uploads need
variants: option (ii), JSON column written by seeder + upload hook.
