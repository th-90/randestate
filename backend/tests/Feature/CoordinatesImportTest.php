<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the coordinates:import command — the path that fills plot
 * latitude/longitude from a CSV exported off the DLS interactive map.
 */
class CoordinatesImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_coordinates_from_a_three_column_csv(): void
    {
        $first = Property::factory()->create(['title' => 'أرض في الجبيهة']);
        $second = Property::factory()->create(['title' => 'شقة في عمان']);

        $path = $this->writeCsv([
            'أرض في الجبيهة,32.0330000,35.8730000',
            'شقة في عمان,31.9500000,35.9300000',
        ]);

        $this->artisan('coordinates:import', ['--path' => $path])
            ->assertSuccessful()
            ->expectsOutputToContain('Imported coordinates for 2 properties.');

        $this->assertSame(32.033, (float) $first->fresh()->latitude);
        $this->assertSame(35.873, (float) $first->fresh()->longitude);
        $this->assertSame(31.95, (float) $second->fresh()->latitude);
        $this->assertSame(35.93, (float) $second->fresh()->longitude);
    }

    public function test_it_handles_the_two_column_lat_lng_shape(): void
    {
        $property = Property::factory()->create(['title' => 'أرض في اربد']);

        // "lat,lng" in one cell — the copy-from-table shape.
        $path = $this->writeCsv(['أرض في اربد,"32.55,35.85"']);

        $this->artisan('coordinates:import', ['--path' => $path])->assertSuccessful();

        $this->assertSame(32.55, (float) $property->fresh()->latitude);
        $this->assertSame(35.85, (float) $property->fresh()->longitude);
    }

    public function test_it_skips_a_header_row(): void
    {
        $property = Property::factory()->create(['title' => 'أرض في الزرقاء']);

        $path = $this->writeCsv([
            'title,latitude,longitude',
            'أرض في الزرقاء,32.1,36.1',
        ]);

        $this->artisan('coordinates:import', ['--path' => $path])
            ->assertSuccessful()
            ->expectsOutputToContain('Imported coordinates for 1 property.');

        $this->assertSame(32.1, (float) $property->fresh()->latitude);
    }

    public function test_it_skips_invalid_rows_and_reports_unmatched_titles(): void
    {
        $property = Property::factory()->create(['title' => 'أرض في مادبا']);

        $path = $this->writeCsv([
            'أرض في مادبا,31.7,35.8',
            'لا وجود لها,32.0,36.0',
            'أرض في مادبا,95.0,35.8',
            'أرض في مادبا,31.7,abc',
        ]);

        $this->artisan('coordinates:import', ['--path' => $path])
            ->assertSuccessful()
            ->expectsOutputToContain('Imported coordinates for 1 property.')
            ->expectsOutputToContain('1 row(s) matched no property')
            ->expectsOutputToContain('2 row(s) skipped');

        // The valid row landed; the out-of-range and non-numeric rows did not
        // clobber it (the last valid write wins, so 31.7/35.8 stands).
        $this->assertSame(31.7, (float) $property->fresh()->latitude);
        $this->assertSame(35.8, (float) $property->fresh()->longitude);
    }

    public function test_it_handles_arabic_locale_excel_semicolon_and_decimal_commas(): void
    {
        $property = Property::factory()->create(['title' => 'أرض في عجلون']);

        // Arabic-locale Excel: ';' delimiter, ',' decimal separator.
        $path = $this->writeCsv(['أرض في عجلون;32,033;35,873']);

        $this->artisan('coordinates:import', ['--path' => $path])->assertSuccessful();

        $this->assertSame(32.033, (float) $property->fresh()->latitude);
        $this->assertSame(35.873, (float) $property->fresh()->longitude);
    }

    public function test_it_fails_when_the_file_is_missing(): void
    {
        $this->artisan('coordinates:import', ['--path' => '/nonexistent/coords.csv'])
            ->assertFailed();
    }

    /**
     * @param  list<string>  $lines
     */
    private function writeCsv(array $lines): string
    {
        $path = tempnam(sys_get_temp_dir(), 'coords_');
        file_put_contents($path, implode("\n", $lines)."\n");

        return $path;
    }
}
