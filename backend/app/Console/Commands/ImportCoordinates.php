<?php

namespace App\Console\Commands;

use App\Models\Property;
use Illuminate\Console\Command;

/**
 * Imports plot coordinates (latitude/longitude) from a CSV exported from the
 * DLS interactive map (maps.dls.gov.jo → parcel info → coordinates → export).
 *
 * Accepted shapes per row:
 *   title,latitude,longitude        (3 columns)
 *   title,"lat,lng" or "lat lng"    (2 columns — the copy-from-table shape)
 *
 * Delimiter is auto-detected (`,` vs `;`), a header row is skipped, and
 * Arabic-locale Excel decimal commas ("32,033") are normalised when the
 * delimiter is `;`. Rows that fail validation or match no title are reported
 * and skipped — the command is safe to re-run after fixing them.
 */
class ImportCoordinates extends Command
{
    protected $signature = 'coordinates:import
        {--path= : Path to the CSV file}';

    protected $description = 'Import plot coordinates from a CSV (title, latitude, longitude)';

    public function handle(): int
    {
        $path = $this->option('path');
        if (blank($path) || ! is_file($path)) {
            $this->error('CSV file not found: '.($path ?: '(no --path given)'));

            return self::FAILURE;
        }

        $rows = $this->readRows($path);
        if ($rows === []) {
            $this->error('No data rows found in the CSV.');

            return self::FAILURE;
        }

        $imported = 0;
        $unmatched = [];
        $skipped = [];

        foreach ($rows as $line => $cells) {
            $parsed = $this->parseRow($cells);
            if ($parsed === null) {
                $skipped[] = "line {$line}: expected 2 or 3 columns, got ".count($cells);

                continue;
            }

            [$title, $lat, $lng] = $parsed;

            if (blank($title)) {
                $skipped[] = "line {$line}: blank title";

                continue;
            }

            if (! is_numeric($lat) || ! is_numeric($lng)) {
                $skipped[] = "line {$line}: non-numeric coordinates '{$lat}', '{$lng}'";

                continue;
            }

            $lat = (float) $lat;
            $lng = (float) $lng;

            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                $skipped[] = "line {$line}: coordinates out of range ({$lat}, {$lng})";

                continue;
            }

            $property = Property::query()->where('title', $title)->first();
            if ($property === null) {
                $unmatched[] = "line {$line}: no property titled '{$title}'";

                continue;
            }

            $property->update(['latitude' => $lat, 'longitude' => $lng]);
            $imported++;
        }

        $this->info("Imported coordinates for {$imported} propert".($imported === 1 ? 'y' : 'ies').'.');

        if ($unmatched !== []) {
            $this->warn(count($unmatched).' row(s) matched no property:');
            foreach ($unmatched as $message) {
                $this->line("  - {$message}");
            }
        }

        if ($skipped !== []) {
            $this->warn(count($skipped).' row(s) skipped:');
            foreach ($skipped as $message) {
                $this->line("  - {$message}");
            }
        }

        return self::SUCCESS;
    }

    /**
     * @return list<list<string>>
     */
    private function readRows(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        $first = fgets($handle);
        rewind($handle);

        // Arabic-locale Excel exports use ';' as the delimiter and ',' as the
        // decimal separator, so both can appear equally often on one line —
        // prefer ';' on a tie (a comma-delimited file never ties, since its
        // decimals are dots).
        $delimiter = substr_count((string) $first, ';') >= substr_count((string) $first, ',') ? ';' : ',';

        $rows = [];
        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            $cells = array_values(array_filter(array_map(
                fn ($cell): string => trim((string) $cell),
                $cells,
            ), fn (string $cell): bool => $cell !== ''));

            if ($cells === []) {
                continue;
            }

            // Skip a header row (title, latitude, longitude) when present.
            if ($rows === [] && ! $this->looksLikeCoordinates($cells)) {
                continue;
            }

            $rows[] = $cells;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @param  list<string>  $cells
     * @return array{0: string, 1: string, 2: string}|null
     */
    private function parseRow(array $cells): ?array
    {
        if (count($cells) === 3) {
            return [$cells[0], $this->toFloat($cells[1]), $this->toFloat($cells[2])];
        }

        if (count($cells) === 2) {
            $pair = preg_split('/[, ]+/', $cells[1]);
            if (is_array($pair) && count($pair) === 2) {
                return [$cells[0], $this->toFloat($pair[0]), $this->toFloat($pair[1])];
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $cells
     */
    private function looksLikeCoordinates(array $cells): bool
    {
        $parsed = $this->parseRow($cells);

        return $parsed !== null && is_numeric($parsed[1]) && is_numeric($parsed[2]);
    }

    /**
     * Normalise Arabic-locale decimal commas ("32,033" → 32.033) and strip
     * thousands separators ("1,234" → 1234) when the delimiter is not ','.
     */
    private function toFloat(string $value): string
    {
        $value = trim($value);

        if (str_contains($value, ',') && ! str_contains($value, '.')) {
            $value = str_replace(',', '.', $value);
        }

        return $value;
    }
}
