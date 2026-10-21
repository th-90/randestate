<?php

namespace Tests\Feature;

use App\Support\ImageUpload;
use App\Support\ImageWatermark;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The watermark is applied at upload time: centred, semi-transparent, and the
 * logo's own transparent background must leave the photo untouched.
 */
class ImageWatermarkTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = sys_get_temp_dir().'/wm-test-'.uniqid().'.jpg';

        // A flat mid-blue photo, so any change is attributable to the logo.
        $image = imagecreatetruecolor(960, 720);
        imagefilledrectangle($image, 0, 0, 960, 720, imagecolorallocate($image, 40, 90, 160));
        imagejpeg($image, $this->path, 95);
        imagedestroy($image);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);

        parent::tearDown();
    }

    public function test_it_watermarks_the_centre_and_leaves_the_edges_alone(): void
    {
        $this->assertTrue(ImageWatermark::apply($this->path));

        $image = imagecreatefromjpeg($this->path);

        // A corner is untouched: the logo is centred, not tiled. JPEG is
        // lossy, so allow a couple of levels of drift.
        $corner = imagecolorsforindex($image, imagecolorat($image, 5, 5));
        $this->assertEqualsWithDelta([40, 90, 160], [$corner['red'], $corner['green'], $corner['blue']], 3);

        // The centre carries the logo colour, blended toward the photo.
        $centre = imagecolorsforindex($image, imagecolorat($image, 480, 360));
        $this->assertNotEqualsWithDelta([40, 90, 160], [$centre['red'], $centre['green'], $centre['blue']], 3);

        imagedestroy($image);
    }

    public function test_the_watermark_is_semi_transparent_not_a_solid_block(): void
    {
        $this->assertTrue(ImageWatermark::apply($this->path));

        $image = imagecreatefromjpeg($this->path);

        // The logo glyph is 15,148,217. At 35% opacity over 40,90,160 the
        // result must sit strictly between the two, not on the logo colour.
        $centre = imagecolorsforindex($image, imagecolorat($image, 480, 360));

        $this->assertLessThan(40, $centre['red'], 'red must be pulled toward the logo colour');
        $this->assertGreaterThan(15, $centre['red'], 'red must not reach the logo colour (that would be opaque)');
        $this->assertGreaterThan(90, $centre['green'], 'green must be lifted toward the logo colour');
        $this->assertLessThan(148, $centre['green'], 'green must not reach the logo colour');

        imagedestroy($image);
    }

    public function test_the_logos_transparent_background_leaves_the_photo_visible(): void
    {
        $this->assertTrue(ImageWatermark::apply($this->path));

        $image = imagecreatefromjpeg($this->path);

        // Scan the whole watermark band, not one row: the logo's transparent
        // background must leave photo-coloured pixels inside its bounding box.
        $untouched = 0;

        for ($x = 380; $x <= 580; $x += 4) {
            for ($y = 300; $y <= 420; $y += 4) {
                $pixel = imagecolorsforindex($image, imagecolorat($image, $x, $y));

                if (abs($pixel['red'] - 40) <= 3 && abs($pixel['green'] - 90) <= 3 && abs($pixel['blue'] - 160) <= 3) {
                    $untouched++;
                }
            }
        }

        $this->assertGreaterThan(0, $untouched, 'transparent logo areas must show the photo through');

        imagedestroy($image);
    }

    public function test_a_missing_file_is_reported_rather_than_thrown(): void
    {
        $this->assertFalse(ImageWatermark::apply('/tmp/definitely-not-here-'.uniqid().'.jpg'));
    }

    public function test_a_failed_watermark_never_loses_the_upload(): void
    {
        Storage::fake('public');

        // A path with no file behind it: the helper must return the path
        // unchanged so the upload still succeeds.
        $this->assertSame('properties/missing.jpg', ImageUpload::watermarkStored('properties/missing.jpg', 'public'));
    }
}
