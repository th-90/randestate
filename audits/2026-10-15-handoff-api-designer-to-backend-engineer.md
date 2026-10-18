# Handoff — Architecture & Contracts → Backend Engineering

**Task:** Decide the responsive-image (`srcset`/`sizes`) contract for randestate
property images — decision D2 in `audits/2026-10-14-fix-plan.md:12,67-68`,
deferred pending an api-designer recommendation. Asked by the project owner.
**State:** `done` (decision + contract) / `partial` (nothing implemented — the
task was explicitly read-only, so every implementation step below is still open)

## Changed

No project file was created, edited or deleted. Only two documents were added,
both in `audits/`:

| File | Change |
|---|---|
| `randestate/audits/2026-10-15-api-designer-responsive-images.md` | The decision, the contract shape, the frontend consumption, the degradation rules, the trade-offs |
| `randestate/audits/2026-10-15-handoff-api-designer-to-backend-engineer.md` | This file |

Everything else in this handoff is a *proposal*, not an applied change.

## Verified

The decision rests on two measured facts. Both commands and their real output:

**1. The API returns two different URL shapes — this is why derived filenames
(option b) fail.**

```
$ php artisan tinker --execute 'foreach (App\Models\Property::query()->whereNotNull("image")->get(["id","image"]) as $p) { echo $p->id." => ".$p->image.PHP_EOL; }'
15 => /properties/p15-1.jpg
…
24 => /properties/p24-1.jpg
26 => properties/01M4JNW6G87SAJJQA84E9Q12XN.jpeg
27 => properties/01M4JSYTHWEBVJC782K1NTEW4Z.jpeg

$ php artisan tinker --execute '$p = App\Models\Property::find(26); echo "image_url: ".$p->image_url.PHP_EOL; echo "gallery: ".json_encode($p->galleryUrls()).PHP_EOL; $d = App\Models\Property::find(15); echo "demo image_url: ".$d->image_url.PHP_EOL;'
image_url: http://localhost:8000/storage/properties/01M4JNW6G87SAJJQA84E9Q12XN.jpeg
gallery: ["http:\/\/localhost:8000\/storage\/properties\/01M4JNW6GDMP7S8RFT80RHB3TE.jpeg"]
demo image_url: /properties/p15-1.jpg
```

Demo images are relative (`/properties/p15-1.jpg`); real Filament uploads are
absolute ULID names (`http://localhost:8000/storage/properties/01M4JNW6G87SAJJQA84E9Q12XN.jpeg`).
A frontend that appends `-480` produces a URL that does not exist for every real
listing.

**2. The backend can generate variants without a new dependency.**

```
$ composer show 2>/dev/null | grep -iE "intervention|glide|image|imagick"
(none)

$ php -m | grep -iE "^gd$|^imagick$|^exif$"
exif
gd
```

PHP `gd` is available, so `imagescale()` + `imagewebp()` can produce real-upload
variants natively. `ImageUpload::ALLOWED_MIMES` already admits `image/webp` and
`image/avif` (`ImageUpload.php:20-25`).

**Not run:** no browser (the `sizes` values are arithmetic from the Tailwind
classes, not a viewport trace); no variant files exist yet, so the JSON in the
report is a specification, not an observed response.

## Not done / do not redo

**Deliberately not done:**
- **The `image_variants` field itself.** Read-only task. The contract is in the
  report; the resource change is yours.
- **The frontend `srcset`/`sizes` markup** (`PropertyCard.jsx:20-25`,
  `Gallery.jsx:36,79`). That is `frontend-engineer`, and it must wait for the
  field to exist — a `srcset` pointing at files that do not exist is worse than
  no `srcset` (`2026-10-14-handoff-perf-engineer-to-data-engineer.md:58`).
- **The demo-image pipeline** (generator + seeder). That is `data-engineer`; the
  perf handoff already covers it (`2026-10-14-handoff-perf-engineer-to-data-engineer.md`).
- **Real-upload variant generation.** GD makes it feasible, but it is a new
  upload hook / queued job and was out of scope for a contract decision.

**Do not redo:**
- **Do not derive filenames in the frontend.** Option (b) is rejected: it breaks
  on real uploads (verified above) and moves the naming convention into the
  client. The whole point of the map is that the client never guesses.
- **Do not add a composer image dependency.** GD is installed; `intervention/image`
  would be a dependency change requiring approval (`backend/AGENTS.md`) for no
  gain at this scale.
- **Do not change the types of `image` / `images`.** They are strings today
  (`PropertyResource.php:30-31`) and every consumer uses them as `src` strings
  (`PropertyCard.jsx:21`, `Gallery.jsx:13,36,79`). Retyping them to objects is a
  breaking change; the new field is additive instead.
- **Do not key the map by array index.** `Gallery.jsx:13` filters `images`
  against `cover` before rendering, so any index-aligned array desynchronises.
  Key by the exact URL string.
- **Do not include a variant that does not exist.** A failed `srcset` candidate
  does not fall back to `src`; the image breaks. The server must guarantee
  existence — the client cannot.

**Open questions for Backend Engineering:**
1. **Which population option?** (i) derive by path convention at serialization
   time (no migration, demo-only, hardcodes the frontend's asset convention in
   the backend) or (ii) store the map in a nullable JSON column written by the
   seeder + upload hook (uniform, works for both sources, needs a migration).
   The report recommends (ii) as the target, (i) as the minimal demo-only step.
   The contract is identical either way — this is an implementation choice.
2. **Generate real-upload variants now or later?** Until they exist, real
   uploads have no map and fall back to `src` (safe). Doing it now means an
   upload hook using GD; doing it later means the two real listings stay
   single-size. Needs an owner's call.
3. **Is `APP_URL` correct in production?** The absolute URL for real uploads is
   built from it (`config/filesystems.php:44`). The map keys follow it
   automatically, but a wrong `APP_URL` means wrong keys.

## Evidence

- Decision and full contract: `randestate/audits/2026-10-15-api-designer-responsive-images.md`.
- URL split: `Property.php:105` (paths starting with `/` pass through) vs `:109`
  (`Storage::disk('public')->url()`); `config/filesystems.php:44`; `.env:5`
  (`APP_URL=http://localhost:8000`).
- Resource fields: `PropertyResource.php:19-49` (`image`:30, `images`:31).
- Same resource serves list and detail: `PropertyController.php:83,109,116`.
- Frontend consumers: `PropertyCard.jsx:19-25`, `Gallery.jsx:6,13,36,74,79`,
  `PropertyDetail.jsx:88,90`.
- Grid classes for `sizes`: `Listings.jsx:115`, `Home.jsx:92`,
  `PropertyDetail.jsx:88`; Tailwind v4 defaults (`package.json:19,21`).
- GD availability: `php -m` → `gd`, `exif`; `ImageUpload.php:20-25`.
- The "no broken srcset" warning: `2026-10-14-handoff-perf-engineer-to-data-engineer.md:58`.
- Additive-only / unversioned convention: `2026-10-05-api-designer-public-api-contract.md:333`.
- Unbounded list payload (why the map's size matters): `2026-10-05-api-designer-public-api-contract.md:270-274`.
