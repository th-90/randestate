<?php

namespace App\Console\Commands;

use App\Models\DlsLocation;
use App\Models\Governorate;
use Illuminate\Console\Command;
use ZipArchive;

/**
 * Imports tablecodingvillages.xlsx (DLS cadastral registry) into dls_locations.
 * Plain-XML xlsx parsing on purpose: no spreadsheet package needed.
 */
class ImportDlsLocations extends Command
{
    protected $signature = 'dls:import
        {--path= : Path to tablecodingvillages.xlsx (defaults to storage/app/private/dls)}';

    protected $description = 'Import the DLS table/village registry from tablecodingvillages.xlsx';

    private const SHEET_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public function handle(): int
    {
        $path = $this->option('path') ?: storage_path('app/private/dls/tablecodingvillages.xlsx');

        if (! is_file($path)) {
            $this->error("DLS file not found: {$path}");

            return self::FAILURE;
        }

        $rows = $this->readRows($path);
        if ($rows === []) {
            $this->error('No data rows found in the DLS file.');

            return self::FAILURE;
        }

        $governorateIds = Governorate::pluck('id', 'name_ar');
        $map = config('dls.governorate_map');
        $records = [];

        foreach ($rows as [$line, $cells]) {
            [$gov, $district, $village, $villageCode, $basin, $basinNumber, $neighborhood, $neighborhoodNumber] = $cells;

            if ($gov === config('dls.header')) {
                continue;
            }

            if (blank($gov) || blank($district)) {
                continue;
            }

            $siteGovernorate = $map[$gov] ?? null;
            if ($siteGovernorate === null || ! isset($governorateIds[$siteGovernorate])) {
                $this->error("Unmapped DLS governorate '{$gov}' on line {$line} — refusing a partial import.");

                return self::FAILURE;
            }

            foreach (['village code' => $villageCode, 'basin number' => $basinNumber, 'neighborhood number' => $neighborhoodNumber] as $what => $value) {
                if ($value === null || ! ctype_digit((string) $value)) {
                    $this->error("Non-numeric {$what} '{$value}' on line {$line} — refusing a partial import.");

                    return self::FAILURE;
                }
            }

            $records[] = [
                'governorate_id' => $governorateIds[$siteGovernorate],
                'dls_governorate' => $gov,
                'district' => $district,
                'village' => $village,
                'village_code' => (int) $villageCode,
                'basin' => $basin,
                'basin_number' => (int) $basinNumber,
                'neighborhood' => $neighborhood,
                'neighborhood_number' => (int) $neighborhoodNumber,
            ];
        }

        DlsLocation::query()->delete();
        foreach (array_chunk($records, 500) as $chunk) {
            DlsLocation::insert($chunk);
        }

        $this->info('Imported '.count($records).' DLS locations.');

        return self::SUCCESS;
    }

    /**
     * @return list<array{0: int, 1: array{0: ?string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string, 6: ?string, 7: ?string}}>
     */
    private function readRows(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            $this->error("Cannot open xlsx: {$path}");

            return [];
        }

        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            $this->error('xl/worksheets/sheet1.xml missing — unexpected xlsx layout.');

            return [];
        }

        $shared = $this->parseSharedStrings($sharedXml === false ? null : $sharedXml);

        $sheet = simplexml_load_string($sheetXml);
        if ($sheet === false) {
            $this->error('Cannot parse sheet XML.');

            return [];
        }

        $rows = [];
        foreach ($sheet->children(self::SHEET_NS)->sheetData->children(self::SHEET_NS)->row as $row) {
            $cells = [];
            foreach ($row->children(self::SHEET_NS)->c as $cell) {
                // NB: $cell['r'] style access comes back empty for elements
                // pulled out of a namespaced tree on this libxml build —
                // attributes() is the reliable path.
                $attrs = $cell->attributes();
                $index = $this->columnIndex((string) $attrs['r']);
                if ($index === null || $index > 7) {
                    continue;
                }

                $value = (string) $cell->children(self::SHEET_NS)->v;
                $cells[$index] = ((string) $attrs['t'] === 's') ? ($shared[(int) $value] ?? null) : $value;
            }

            $rows[] = [(int) $row->attributes()['r'], [
                $cells[0] ?? null, $cells[1] ?? null, $cells[2] ?? null, $cells[3] ?? null,
                $cells[4] ?? null, $cells[5] ?? null, $cells[6] ?? null, $cells[7] ?? null,
            ]];
        }

        return $rows;
    }

    /** @return list<string> */
    private function parseSharedStrings(?string $xml): array
    {
        if ($xml === null) {
            return [];
        }

        $doc = simplexml_load_string($xml);
        $strings = [];

        foreach ($doc->children(self::SHEET_NS)->si as $si) {
            $parts = [];
            foreach ($si->children(self::SHEET_NS)->t as $t) {
                $parts[] = (string) $t;
            }
            foreach ($si->children(self::SHEET_NS)->r as $run) {
                foreach ($run->children(self::SHEET_NS)->t as $t) {
                    $parts[] = (string) $t;
                }
            }
            $strings[] = implode('', $parts);
        }

        return $strings;
    }

    /** 'B7' → 1, 'AB12' → 27. Null when the cell has no reference. */
    private function columnIndex(string $cellRef): ?int
    {
        if (! preg_match('/^([A-Z]+)/', $cellRef, $m)) {
            return null;
        }

        $index = 0;
        foreach (str_split($m[1]) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index - 1;
    }
}
