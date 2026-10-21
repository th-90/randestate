<?php

namespace App\Support;

use GdImage;

/**
 * Applies the company logo as a centred, semi-transparent watermark.
 *
 * Runs once at upload time (via the FileUpload `saveUploadedFileUsing` hook),
 * not on render: the file is a local path exactly once, and re-watermarking a
 * served image on every request would be both slow and lossy.
 *
 * GD only — the host has no Imagick and the project has no image library
 * dependency, and GD covers the four allowed raster types.
 */
class ImageWatermark
{
    /**
     * Logo opacity, 0–100. Low enough to read the photo through it, high
     * enough to be visible on both light and dark images.
     */
    private const OPACITY = 15;

    /**
     * Logo width as a fraction of the image's *shorter* side, so the mark
     * scales with the photo and never overflows a portrait crop.
     */
    private const WIDTH_RATIO = 0.7;

    /** Never scale the logo above this fraction of the shorter side. */
    private const MAX_WIDTH_RATIO = 1.0;

    /**
     * Watermark the file at $path in place. Returns false when the image
     * cannot be processed — the caller keeps the original rather than losing
     * the upload, so a watermark failure never costs the user their photo.
     */
    public static function apply(string $path, ?string $logoPath = null): bool
    {
        $logoPath ??= public_path('logo.png');

        if (! is_file($path) || ! is_file($logoPath)) {
            return false;
        }

        $image = self::load($path);

        if (! $image instanceof GdImage) {
            return false;
        }

        $logo = @imagecreatefrompng($logoPath);

        if (! $logo instanceof GdImage) {
            imagedestroy($image);

            return false;
        }

        try {
            self::stamp($image, $logo);

            return self::save($image, $path);
        } finally {
            imagedestroy($image);
            imagedestroy($logo);
        }
    }

    private static function stamp(GdImage $image, GdImage $logo): void
    {
        $imageWidth = imagesx($image);
        $imageHeight = imagesy($image);
        $logoWidth = imagesx($logo);
        $logoHeight = imagesy($logo);

        $shorterSide = min($imageWidth, $imageHeight);

        $targetWidth = (int) round($shorterSide * self::WIDTH_RATIO);
        $targetWidth = min($targetWidth, (int) round($shorterSide * self::MAX_WIDTH_RATIO));
        $targetWidth = max($targetWidth, 1);

        $targetHeight = (int) round($logoHeight * ($targetWidth / $logoWidth));
        $targetHeight = max($targetHeight, 1);

        // Scale the logo once, then blend the scaled copy pixel by pixel.
        $scaled = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);
        $transparent = imagecolorallocatealpha($scaled, 0, 0, 0, 127);
        imagefilledrectangle($scaled, 0, 0, $targetWidth, $targetHeight, $transparent);
        imagecopyresampled($scaled, $logo, 0, 0, 0, 0, $targetWidth, $targetHeight, $logoWidth, $logoHeight);

        $x = (int) round(($imageWidth - $targetWidth) / 2);
        $y = (int) round(($imageHeight - $targetHeight) / 2);

        self::blend($image, $scaled, $x, $y, $targetWidth, $targetHeight);

        imagedestroy($scaled);
    }

    /**
     * Blend the scaled logo onto the photo at OPACITY.
     *
     * Done by hand rather than with imagecopy: GD has no per-layer opacity,
     * and the photo may be a JPEG with no alpha channel at all, so raising the
     * stamped pixel's alpha would do nothing. Instead each pixel is mixed
     * toward the logo colour by the logo's own coverage (its alpha) times the
     * target opacity — which keeps the logo's transparent background fully
     * transparent and makes the glyph semi-transparent.
     */
    private static function blend(GdImage $image, GdImage $logo, int $x, int $y, int $width, int $height): void
    {
        $opacity = self::OPACITY / 100;

        for ($px = 0; $px < $width; $px++) {
            for ($py = 0; $py < $height; $py++) {
                $logoPixel = imagecolorat($logo, $px, $py);
                $logoAlpha = ($logoPixel >> 24) & 0x7F;

                // Fully transparent logo pixel: leave the photo untouched.
                if ($logoAlpha >= 127) {
                    continue;
                }

                // Coverage: 0 = fully transparent, 1 = fully opaque.
                $coverage = (127 - $logoAlpha) / 127;

                $logoRed = ($logoPixel >> 16) & 0xFF;
                $logoGreen = ($logoPixel >> 8) & 0xFF;
                $logoBlue = $logoPixel & 0xFF;

                $targetX = $x + $px;
                $targetY = $y + $py;

                $photoPixel = imagecolorat($image, $targetX, $targetY);
                $photoRed = ($photoPixel >> 16) & 0xFF;
                $photoGreen = ($photoPixel >> 8) & 0xFF;
                $photoBlue = $photoPixel & 0xFF;

                $mix = $coverage * $opacity;

                $red = (int) round($photoRed + ($logoRed - $photoRed) * $mix);
                $green = (int) round($photoGreen + ($logoGreen - $photoGreen) * $mix);
                $blue = (int) round($photoBlue + ($logoBlue - $photoBlue) * $mix);

                $color = imagecolorallocate($image, $red, $green, $blue);
                imagesetpixel($image, $targetX, $targetY, $color);
            }
        }
    }

    private static function load(string $path): ?GdImage
    {
        $info = @getimagesize($path);

        if ($info === false) {
            return null;
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            IMAGETYPE_AVIF => function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : null,
            default => null,
        };

        if (! $image instanceof GdImage) {
            return null;
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        return $image;
    }

    private static function save(GdImage $image, string $path): bool
    {
        $type = @getimagesize($path)[2] ?? null;

        return match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, $path, 90),
            IMAGETYPE_PNG => imagepng($image, $path),
            IMAGETYPE_WEBP => imagewebp($image, $path, 90),
            IMAGETYPE_AVIF => function_exists('imageavif') ? imageavif($image, $path) : false,
            default => false,
        };
    }
}
