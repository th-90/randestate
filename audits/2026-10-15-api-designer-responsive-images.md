# Responsive-image contract — randestate property images (decision D2)

**Date:** 2026-10-15
**Agent:** api-designer
**Scope:** the `srcset`/`sizes` contract for `PropertyCard.jsx:20-25` and
`Gallery.jsx:36,79`; the `PropertyResource` image fields; the demo-image
pipeline; the `image`/`images` URL contract.
**Mode:** read-only. No files edited. Every claim cites `file:line` or a command
with its output.
**Decision requested:** D2 in `audits/2026-10-14-fix-plan.md:12,67-68` —
(a) API variant map, or (b) derived filenames.

**Correction to the cited line numbers.** The task and the perf audit cite
`PropertyCard.jsx:31-36` and `Gallery.jsx:39,82` for the images. Those lines are
stale: `PropertyCard.jsx:31-36` is the `is_featured` badge and `Gallery.jsx:39`
is a comment. The actual `<img>` elements are `PropertyCard.jsx:20-25`,
`Gallery.jsx:36` (main) and `Gallery.jsx:79` (thumbnail). This report uses the
real lines.

---

## Decision

**Recommendation: (a) an API variant map.** The backend returns a named-size map
per image; the frontend looks the map up and never guesses a filename.

**Why not (b):** derived filenames break on real uploads. The API returns two
kinds of image URL — demo images are relative (`/properties/p15-1.jpg`) and real
Filament uploads are absolute ULID names
(`http://localhost:8000/storage/properties/01M4JNW6G87SAJJQA84E9Q12XN.jpeg`). A
frontend that appends `-480` produces a URL that does not exist for every real
listing, and a failed `srcset` candidate does not fall back to `src` — the image
breaks. The perf handoff already warns about exactly this
(`2026-10-14-handoff-perf-engineer-to-data-engineer.md:58`).

---

## Summary

| # | Sev | Item | Location |
|---|-----|------|----------|
| 1 | **High** | Option (b) breaks every real upload: ULID filenames have no `-480` variant, and a failed `srcset` candidate does not fall back to `src` | `Property.php:99-110`; verified output §Evidence |
| 2 | **High** | The API returns a **mix** of relative and absolute image URLs. The variant-map keys must match the `image`/`images` strings exactly, so this inconsistency is load-bearing for the contract | `Property.php:105` vs `:109`; verified §Evidence |
| 3 | **Medium** | No image-processing composer package is installed, but **PHP `gd` + `exif` are available**, so the backend can generate real-upload variants natively — no new dependency | `composer show` → none; `php -m` → `gd`, `exif` |
| 4 | **Medium** | The same `PropertyResource` serves list and detail, so the variant map ships on every card. That is correct (cards need it) but it grows the already-unbounded list payload | `PropertyController.php:83,109,116`; `2026-10-05-api-designer-public-api-contract.md:270-274` |
| 5 | **Low** | The frontend has no `srcset` today; adding it is additive and safe | `PropertyCard.jsx:20-25`, `Gallery.jsx:36,79` |

---

## The contract

### 1. What the API returns

Add **one** field to `PropertyResource` (`PropertyResource.php:19-49`):

```json
{
  "image": "/properties/p15-1.jpg",
  "images": ["/properties/p15-2.jpg", "/properties/p15-3.jpg"],
  "image_variants": {
    "/properties/p15-1.jpg": { "480": "/properties/p15-1-480.webp", "960": "/properties/p15-1.jpg" },
    "/properties/p15-2.jpg": { "480": "/properties/p15-2-480.webp", "960": "/properties/p15-2.jpg" },
    "/properties/p15-3.jpg": { "480": "/properties/p15-3-480.webp", "960": "/properties/p15-3.jpg" }
  }
}
```

Rules:

- **Key** = the exact URL string that appears in `image` or `images`. Built from
  the same `toPublicUrl()` call (`Property.php:99-110`), so it always matches.
- **Value** = `{ "<width>": "<url>" }`, width as a string (JSON object keys are
  strings). Widths are intrinsic pixel widths.
- **The original width is included** (here `"960"`), so a retina display can pick
  the full-size image. Without it, `srcset` would offer only 480w and retina
  would render blurry.
- **Only variants that exist are included.** This is load-bearing — see §3.
- **Absent / `null` / `{}`** when the backend has no variants for an image (e.g.
  real uploads today). The field is always present but may be empty.
- **Format-agnostic.** The map carries whatever URLs the pipeline produces
  (`.webp`, `.avif`, `.jpg`). The frontend never parses the extension, so the
  WebP decision (perf #1 / D3) is independent of this contract.

Why a URL-keyed map and not a parallel array: `Gallery.jsx:13` filters `images`
against `cover` before rendering, so any index-aligned array would desynchronise.
A URL-keyed map has no alignment assumption. The cost is that the base URL is
duplicated as a key and as the `"960"` value — ~40 bytes per image, negligible
against the full descriptions the list already ships
(`2026-10-05-api-designer-public-api-contract.md:270-274`).

### 2. What the frontend does

One shared helper — new `frontend/src/lib/image.js`, matching the existing
`lib/direction.js` / `lib/location.js` convention:

```js
/** Build a srcset from the API variant map; undefined when there is none. */
export function srcSetFor(src, variants) {
  const sizes = variants?.[src];
  if (!sizes) return undefined;
  return Object.entries(sizes).map(([w, url]) => `${url} ${w}w`).join(', ');
}
```

Card (`PropertyCard.jsx:20-25`):

```jsx
<img
  src={property.image}
  srcSet={srcSetFor(property.image, property.image_variants)}
  sizes="(min-width:1024px) 357px, (min-width:640px) 50vw, 100vw"
  alt={localized(property.title, property.title_en)}
  loading="lazy"
  className="h-full w-full object-cover transition duration-300 group-hover:scale-105"
/>
```

Gallery main (`Gallery.jsx:36`):

```jsx
<img
  src={current}
  srcSet={srcSetFor(current, image_variants)}
  sizes="(min-width:1024px) 728px, 100vw"
  alt={alt}
  className="h-full w-full object-cover"
/>
```

Gallery thumbnail (`Gallery.jsx:79`): `sizes="96px"`.

The Gallery must receive the map as a prop — it currently takes only
`cover`/`images` (`Gallery.jsx:6`), so `PropertyDetail.jsx:90` must pass
`image_variants={property.image_variants}`.

The `sizes` values are derived from the actual grid classes, not guessed:

| Surface | Classes | Computed width |
|---|---|---|
| Card | `grid gap-6 sm:grid-cols-2 lg:grid-cols-3` inside `max-w-6xl px-4` (`Listings.jsx:115`, `Home.jsx:92`) | ≥1024px: (1120 − 48)/3 = **357px**; 640–1023px: 2 cols ≈ **50vw**; <640px: **100vw** |
| Gallery main | `lg:grid-cols-[1fr_360px] gap-8` inside `max-w-6xl px-4` (`PropertyDetail.jsx:88`) | ≥1024px: 1120 − 360 − 32 = **728px**; below: **100vw** |
| Gallery thumb | `h-16 w-24` (`Gallery.jsx:74`) | **96px** |

(Tailwind v4 defaults: `max-w-6xl` = 72rem = 1152px, `px-4` = 16px, `gap-6` =
24px, `gap-8` = 32px — `package.json:19,21`.)

The variant should preserve the source aspect ratio (4:3, 960×720) so
`object-cover` crops identically to today. The contract does not require a
specific crop; it only carries URLs.

### 3. How it degrades when a variant is missing

| Case | Frontend behaviour | Result |
|---|---|---|
| `image_variants` absent / `null` / `{}` | `srcSetFor` returns `undefined`; no `srcSet` attribute | `<img src>` alone — today's behaviour |
| `image_variants[src]` absent | same | `<img src>` alone |
| Map has one width only | `srcSet` has one candidate | browser uses it |
| `image` is `null` | card renders the emoji placeholder (`PropertyCard.jsx:26-30`) | unchanged |
| **A variant URL 404s** | **broken image** — browsers do not fall back from a failed `srcset` candidate | **must not happen** |

The last row is why the backend must only emit variants it has actually
produced. The frontend cannot detect a missing variant without a network probe,
so the guarantee has to live server-side. This is the same hazard the perf
handoff flagged (`2026-10-14-handoff-perf-engineer-to-data-engineer.md:58`).

---

## Trade-offs

| | (a) API variant map | (b) derived filenames |
|---|---|---|
| Backend change | new field + pipeline populates it | none |
| Works for demo images | yes | yes (if the generator emits suffixes) |
| Works for real uploads | yes, once variants are generated | **no** — ULID names have no suffix |
| Frontend knows the naming convention | no | yes (couples frontend to the generator) |
| Format change (WebP → AVIF) | backend-only | frontend deploy |
| Broken-image risk | low (server guarantees existence) | high (frontend guesses) |
| Degradation | clean (no map → no `srcset`) | none (cannot tell missing from present) |

Option (b) is smaller today and would work for the 72 demo images. It fails the
moment a real listing appears, and there are already two (properties 26 and 27,
§Evidence). It also moves the naming convention into the frontend, which is the
coupling the API exists to remove.

---

## Backwards compatibility

**Additive — safe.** `image` and `images` keep their string types;
`image_variants` is a new field. Old clients ignore it. No field is removed or
retyped, so no versioning is needed — the house convention is unversioned,
additive-only (`2026-10-05-api-designer-public-api-contract.md:333`).

The frontend change is additive: `src` stays, `srcSet` is added.

---

## Security

- The map contains only public image URLs already exposed via `image`/`images`.
  No PII, no internal paths, no new exposure.
- The map is derived from stored paths, never from client input — no injection
  surface.
- No new endpoint, no new auth surface, no rate-limit change.
- The one new consideration is **enumeration**: the map lists variant URLs. But
  the base URLs are already public and the variants are predictable from them,
  so this adds nothing.

---

## Implementation ownership

| Piece | Owner | Note |
|---|---|---|
| `image_variants` field on `PropertyResource` | backend-engineer | returns the map; empty when none |
| Populate the map (demo images) | data-engineer | seeder writes it, or backend derives by path convention |
| Populate the map (real uploads) | backend-engineer + data-engineer | **GD is available** (`php -m` → `gd`), so no composer dependency is needed; generate at upload time |
| `srcSetFor` + `srcset`/`sizes` markup | frontend-engineer | after the field exists |
| WebP conversion (perf #1) | data-engineer | independent of this contract; the map is format-agnostic |

Two ways to populate the map:

- **(i) Derive by path convention** at serialization time (regex on
  `/properties/p{n}-{v}.{ext}`). No migration; demo-only; hardcodes the
  frontend's asset convention in the backend.
- **(ii) Store the map in a nullable JSON column**, written by the seeder (demo)
  and the upload hook (real). Uniform, no runtime filesystem stats, works for
  both sources; needs a migration.

Recommendation: **(ii)** as the target, **(i)** as the minimal demo-only step if
a migration is unwanted now. The contract is identical either way.

---

## Evidence

Image URL shapes, read from the live model (MySQL reachable from this box):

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

This proves finding 2: demo images are relative, real uploads are absolute. The
split is `Property.php:105` (paths starting with `/` pass through) vs `:109`
(`Storage::disk('public')->url()`, which prefixes `APP_URL` — `config/filesystems.php:44`,
`APP_URL=http://localhost:8000`).

Image-processing capability:

```
$ composer show 2>/dev/null | grep -iE "intervention|glide|image|imagick"
(none)

$ php -m | grep -iE "^gd$|^imagick$|^exif$"
exif
gd
```

So the backend can generate variants with native GD (`imagescale` + `imagewebp`)
without adding a composer dependency. `ImageUpload::ALLOWED_MIMES` already admits
`image/webp` and `image/avif` (`ImageUpload.php:20-25`).

Demo-image inventory (unchanged from the perf audit, re-confirmed):

```
$ ls frontend/public/properties/ | wc -l
72
$ ls frontend/public/properties/ | grep -E '\-480|\-960|webp'
(no output — no variants exist yet)
```

Frontend consumers of the image fields (the full set):

```
$ grep -rn "property.image\|\.images\b" frontend/src/
src/pages/PropertyDetail.jsx:90:  <Gallery cover={property.image} images={property.images} alt={property.title} />
src/components/Gallery.jsx:13:    const all = cover ? [cover, ...images.filter((src) => src !== cover)] : images;
src/components/PropertyCard.jsx:19:  {property.image ? (
src/components/PropertyCard.jsx:21:    src={property.image}
```

No `srcset`/`srcSet` exists anywhere in `frontend/src/` today.

---

## Not verified

- **No browser.** The `sizes` values are computed from the Tailwind classes, not
  measured in a viewport. They are arithmetic, not a trace.
- **No variant files exist yet**, so the map is a specification, not an observed
  response. The JSON above is the proposed shape.
- **The real-upload generation path is not built.** GD availability is verified;
  the upload hook that would use it is not written.
- **`APP_URL` in production is unknown.** The absolute-URL shape for real
  uploads depends on it (`config/filesystems.php:44`); if production sets a
  different host, the map keys follow it automatically because both come from
  `toPublicUrl()`.

---

## Handoff

Contract handed to `backend-engineer` (implement the field + real-upload
generation) with `frontend-engineer` (consume it) and `data-engineer` (demo
pipeline) as downstream:
`audits/2026-10-15-handoff-api-designer-to-backend-engineer.md`.
