<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Server-side image upload hardening.
 *
 * The stored extension is derived from the content-sniffed MIME type, never
 * from the client-supplied filename. Combined with the explicit raster
 * allow-list on the FileUpload fields, this blocks SVG stored XSS and
 * polyglot / PHP-extension uploads (audit findings #2 and #5).
 */
class ImageUpload
{
    /** Raster types only — no SVG (stored XSS) and no wildcard that admits polyglots. */
    public const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
    ];

    public static function extensionForMime(string $mime): string
    {
        return self::ALLOWED_MIMES[$mime]
            ?? throw new RuntimeException("Unsupported image type: {$mime}");
    }

    public static function storageName(UploadedFile $file): string
    {
        return Str::ulid().'.'.self::extensionForMime((string) $file->getMimeType());
    }
}
