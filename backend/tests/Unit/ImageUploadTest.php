<?php

namespace Tests\Unit;

use App\Support\ImageUpload;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ImageUploadTest extends TestCase
{
    public function test_extension_comes_from_content_mime_not_client_filename(): void
    {
        // A file named *.php whose content is a real JPEG must be stored as .jpg.
        // A real temp file is used because UploadedFile::getMimeType() sniffs
        // content (finfo); Laravel's Testing\File guesses from the filename.
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AKfsA/9k='));
        $file = new UploadedFile($path, 'evil.php', null, null, true);

        $this->assertSame('image/jpeg', $file->getMimeType());
        $this->assertSame('jpg', ImageUpload::extensionForMime((string) $file->getMimeType()));

        $name = ImageUpload::storageName($file);
        $this->assertStringEndsWith('.jpg', $name);
        $this->assertStringNotContainsString('php', $name);

        unlink($path);
    }

    public function test_svg_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        ImageUpload::extensionForMime('image/svg+xml');
    }
}
