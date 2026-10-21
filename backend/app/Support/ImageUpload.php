<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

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

    /**
     * Watermark a just-stored upload in place, returning the path unchanged.
     *
     * Called from the FileUpload `saveUploadedFileUsing` hook, so it runs once
     * per upload rather than on every render. A watermark failure must never
     * cost the user their photo: the original is kept and the error reported,
     * so the upload still succeeds.
     */
    public static function watermarkStored(?string $path, string $disk = 'public'): ?string
    {
        if (blank($path)) {
            return $path;
        }

        try {
            $absolute = Storage::disk($disk)->path($path);

            ImageWatermark::apply($absolute);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $path;
    }

    /**
     * Neutral placeholder for a listing with no servable image.
     *
     * An inline data-URI SVG rather than a file: it cannot itself 404, needs
     * no build step or binary asset, and renders identically in light and dark
     * (the tile is a mid-grey that reads on both). The glyph is a simple
     * picture outline, deliberately not a broken-image icon.
     */
    public static function placeholderDataUri(): string
    {
        $svg = <<<'SVG'
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" role="img" aria-label="No image">
            <rect width="40" height="40" fill="#e2e8f0"/>
            <path d="M9 27l7-8 5 6 4-4 6 6z" fill="#94a3b8"/>
            <circle cx="15" cy="14" r="3" fill="#94a3b8"/>
        </svg>
        SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
