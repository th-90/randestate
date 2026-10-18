<?php

namespace App\Console\Commands;

use App\Models\Property;
use App\Support\DlsCoordinates;
use Illuminate\Console\Command;

/**
 * Fetches exact plot coordinates from the DLS ArcGIS services
 * (maps.dls.gov.jo/arcgis/rest/services/*_STG) — the same cadastral data the
 * DLS interactive map shows.
 *
 * DLS secures these services with a token; set DLS_USERNAME/DLS_PASSWORD so the
 * command can mint one (see App\Support\DlsCoordinates). Without them the
 * requests go out anonymously and DLS rejects them, so the command warns up
 * front rather than reporting every property as "no DLS parcel".
 *
 * Matching key: village_code + basin_number + neighborhood_number + plot_number
 * (zero-padded to the DLS widths: 4/3/3/5). plot_number accepts a plain number
 * ("154") or the deed notation ("15/55" → parcel 15). Properties whose codes
 * are incomplete or whose plot number is not parseable are reported and
 * skipped — the command is safe to re-run.
 *
 * ponytail: this is an undocumented endpoint; it may change or be locked down
 * again at any time. Ceiling: if it breaks again, fall back to coordinates:import.
 */
class FetchDlsCoordinates extends Command
{
    protected $signature = 'coordinates:fetch-dls
        {--only-missing : Only fetch properties that have no coordinates yet}
        {--sleep=200 : Milliseconds to wait between requests}';

    protected $description = 'Fetch plot coordinates from the DLS ArcGIS services';

    public function handle(): int
    {
        if (! DlsCoordinates::isConfigured()) {
            $this->warn('DLS credentials are not configured (DLS_USERNAME/DLS_PASSWORD); requests go out anonymously and DLS will reject them.');
        }

        $properties = Property::query()
            ->whereNotNull('village_code')
            ->whereNotNull('basin_number')
            ->whereNotNull('plot_number')
            ->when($this->option('only-missing'), fn ($query) => $query->where(
                fn ($query) => $query->whereNull('latitude')->orWhereNull('longitude'),
            ))
            ->get();

        if ($properties->isEmpty()) {
            $this->info('No properties with a complete DLS reference to fetch.');

            return self::SUCCESS;
        }

        $fetched = 0;
        $unmatched = [];
        $skipped = [];

        foreach ($properties as $property) {
            $where = DlsCoordinates::whereClause(
                (int) $property->village_code,
                (int) $property->basin_number,
                $property->neighborhood_number === null ? null : (int) $property->neighborhood_number,
                (string) $property->plot_number,
            );
            if ($where === null) {
                $skipped[] = "'{$property->title}': plot number '{$property->plot_number}' is not a plain number or X/Y";

                continue;
            }

            $centroid = DlsCoordinates::queryCentroid($where);
            if ($centroid === null) {
                $unmatched[] = "'{$property->title}' ({$where})";

                continue;
            }

            // Round to the column's decimal(10,7) precision.
            $property->update([
                'latitude' => round($centroid[1], 7),
                'longitude' => round($centroid[0], 7),
            ]);
            $fetched++;

            usleep((int) $this->option('sleep') * 1000);
        }

        $this->info("Fetched coordinates for {$fetched} propert".($fetched === 1 ? 'y' : 'ies').'.');

        if ($unmatched !== []) {
            $this->warn(count($unmatched).' propert'.(count($unmatched) === 1 ? 'y' : 'ies').' matched no DLS parcel:');
            foreach ($unmatched as $message) {
                $this->line("  - {$message}");
            }
        }

        if ($skipped !== []) {
            $this->warn(count($skipped).' propert'.(count($skipped) === 1 ? 'y' : 'ies').' skipped:');
            foreach ($skipped as $message) {
                $this->line("  - {$message}");
            }
        }

        return self::SUCCESS;
    }
}
