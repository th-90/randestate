#!/usr/bin/env python3
"""Generate demo listing images into frontend/public/properties/.

Deterministic flat-vector scenes (no external assets): building silhouettes
for listings 1-14, terrain/plot scenes for 15-24. The LISTINGS table below
mirrors backend/database/seeders/PropertySeeder.php — keep the order and
count in sync when either side changes.

Run: python3 scripts/generate_demo_images.py
"""
import random
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

W, H = 960, 720
OUT = Path(__file__).resolve().parents[1] / "frontend" / "public" / "properties"
BRAND = (10, 138, 209)  # --brand #0a8ad1
FONT_PATH = "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"

# (kind, label) — 1-indexed position matches PropertySeeder LISTINGS order.
LISTINGS = [
    ("building", "APARTMENT"),   # 1  apartment-sweifieh-3br
    ("building", "APARTMENT"),   # 2  apartment-dowar7-4br
    ("building", "APARTMENT"),   # 3  apartment-salt-180m2
    ("building", "APARTMENT"),   # 4  apartment-aqaba-seaview
    ("building", "APARTMENT"),   # 5  apartment-russeifa-2br
    ("building", "VILLA"),       # 6  villa-abdoun-400m2
    ("building", "VILLA"),       # 7  villa-fuhais-pool
    ("building", "VILLA"),       # 8  villa-irbid-new
    ("building", "VILLA"),       # 9  villa-tla-alali
    ("building", "HOUSE"),       # 10 house-sweileh-duplex
    ("building", "HOUSE"),       # 11 house-jerash-old
    ("building", "HOUSE"),       # 12 house-zarqa-family
    ("building", "OFFICE"),      # 13 office-shmeisani
    ("building", "OFFICE"),      # 14 office-jubeiha
    ("land", "LAND"),            # 15 land-jubeiha-750
    ("land", "LAND"),            # 16 land-sweileh-1000
    ("land", "LAND"),            # 17 land-russeifa-commercial
    ("land", "LAND"),            # 18 land-ramtha-building
    ("farm", "LAND"),            # 19 land-mafraq-farm
    ("land", "LAND"),            # 20 land-karak-residential
    ("land", "LAND"),            # 21 land-aqaba-investment
    ("land", "LAND"),            # 22 land-madaba-commercial
    ("farm", "LAND"),            # 23 land-tafilah-farm
    ("land", "LAND"),            # 24 land-maan-building
]


def vertical_gradient(size, top, bottom):
    """RGB image filled with a top-to-bottom linear gradient."""
    w, h = size
    img = Image.new("RGB", size)
    px = img.load()
    for y in range(h):
        t = y / max(h - 1, 1)
        row = tuple(round(top[c] + (bottom[c] - top[c]) * t) for c in range(3))
        for x in range(w):
            px[x, y] = row
    return img


def add_caption(img, text):
    overlay = Image.new("RGBA", img.size, (0, 0, 0, 0))
    d = ImageDraw.Draw(overlay)
    d.rounded_rectangle((14, H - 58, 14 + 22 * len(text), H - 16), radius=8, fill=(0, 0, 0, 150))
    try:
        font = ImageFont.truetype(FONT_PATH, 22)
        d.text((28, H - 52), text, fill=(255, 255, 255, 235), font=font)
    except OSError:
        d.text((28, H - 52), text, fill=(255, 255, 255, 235))
    img.paste(Image.alpha_composite(img.convert("RGBA"), overlay).convert("RGB"))
    d2 = ImageDraw.Draw(img)
    d2.rectangle((0, 0, W, 12), fill=BRAND)


def building_scene(idx, label, variant):
    rng = random.Random(idx * 100 + variant)
    dusk = variant == 3
    # Blue-cyan skies for buildings; dusk darkens toward indigo.
    top = (96, 160, 214) if not dusk else (44, 62, 116)
    bottom = (206, 228, 244) if not dusk else (150, 118, 132)
    img = vertical_gradient((W, H), top, bottom)
    d = ImageDraw.Draw(img)

    ground_y = int(H * 0.84)
    # Distant skyline strip.
    x = -20
    while x < W:
        bw = rng.randint(40, 90)
        bh = rng.randint(60, 130)
        d.rectangle((x, ground_y - bh, x + bw, ground_y), fill=(78, 96, 132))
        x += bw + rng.randint(4, 18)

    # Main towers with window grids.
    n_towers = rng.randint(5, 7)
    for _ in range(n_towers):
        bw = rng.randint(80, 170)
        bx = rng.randint(-40, W - 60)
        bh = rng.randint(int(H * 0.30), int(H * 0.58))
        by = ground_y - bh
        shade = rng.randint(28, 52)
        d.rectangle((bx, by, bx + bw, ground_y), fill=(shade, shade + 14, shade + 34))
        lit_p = 0.75 if dusk else 0.45
        wy = by + 14
        while wy < ground_y - 20:
            wx = bx + 10
            while wx + 14 < bx + bw - 6:
                lit = rng.random() < lit_p
                color = (255, 214, 130) if lit else (shade + 24, shade + 36, shade + 58)
                d.rectangle((wx, wy, wx + 12, wy + 14), fill=color)
                wx += 22
            wy += 30

    # Street level.
    d.rectangle((0, ground_y, W, H), fill=(38, 44, 58))
    d.rectangle((0, ground_y + 34, W, ground_y + 40), fill=(214, 196, 120))
    add_caption(img, f"RAND \u00b7 {label} {idx:02d}")
    return img


def land_scene(idx, label, variant, cultivated=False):
    rng = random.Random(idx * 100 + variant)
    horizon = int(H * (0.46 + variant * 0.04))
    # Sand/olive palette; cultivated fields go greener.
    if cultivated:
        top, bottom = (142, 186, 206), (214, 224, 176)
        ground_top, ground_bottom = (126, 158, 96), (74, 104, 62)
    else:
        top, bottom = (150, 194, 216), (228, 226, 194)
        ground_top, ground_bottom = (196, 170, 118), (138, 116, 78)

    sky = vertical_gradient((W, horizon), top, bottom)
    ground = vertical_gradient((W, H - horizon), ground_top, ground_bottom)
    img = Image.new("RGB", (W, H))
    img.paste(sky, (0, 0))
    img.paste(ground, (0, horizon))
    d = ImageDraw.Draw(img)

    # Sun.
    sx, sy = rng.randint(80, W - 80), rng.randint(70, horizon - 90)
    r = rng.randint(34, 52)
    d.ellipse((sx - r, sy - r, sx + r, sy + r), fill=(255, 236, 178))

    # Perspective plot grid.
    rows = 7 if cultivated else 5
    for k in range(1, rows + 1):
        t = (k / rows) ** 1.6
        y = horizon + (H - horizon) * t
        d.line((0, y, W, y), fill=tuple(max(c - 26, 0) for c in ground_top), width=2)
    vx = W * (0.35 + rng.random() * 0.3)
    for fx in (-160, 40, 260, 520, 780, 1120):
        d.line((vx, horizon, fx, H), fill=tuple(max(c - 22, 0) for c in ground_top), width=2)

    # Scattered shrubs.
    for _ in range(rng.randint(3, 6)):
        bx, by = rng.randint(20, W - 40), rng.randint(horizon + 30, H - 40)
        br = rng.randint(8, 18)
        d.ellipse((bx - br, by - br // 2, bx + br, by + br // 2), fill=(58, 84, 52))

    add_caption(img, f"RAND \u00b7 {label} {idx:02d}")
    return img


def main():
    OUT.mkdir(parents=True, exist_ok=True)
    total = 0
    for idx, (kind, label) in enumerate(LISTINGS, start=1):
        for variant in (1, 2, 3):
            if kind == "building":
                img = building_scene(idx, label, variant)
            else:
                img = land_scene(idx, label, variant, cultivated=(kind == "farm"))
            # D3 (demo-only, 2026-10-15): convert in the generator, the single
            # deterministic source — not a build step, not on-upload.
            path = OUT / f"p{idx}-{variant}.webp"
            img.save(path, "WEBP", quality=82, method=6)
            # 480px sibling for srcset (Property::imageVariants derives it by
            # path convention; base + sibling are always written together).
            img.resize((W // 2, H // 2), Image.LANCZOS).save(
                OUT / f"p{idx}-{variant}-480.webp", "WEBP", quality=82, method=6
            )
            total += 1
    print(f"wrote {total} base images + {total} -480 siblings to {OUT}")


if __name__ == "__main__":
    main()
