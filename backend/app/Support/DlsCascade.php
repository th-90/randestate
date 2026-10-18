<?php

namespace App\Support;

use App\Models\DlsLocation;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared DLS cadastral cascade for the public lead forms.
 *
 * A lead stores DLS codes (district / village_code / basin_number); the place
 * names are always resolved from dls_locations server-side, so a client cannot
 * persist a name that disagrees with its codes. The cascade is
 * governorate → district → village → basin: each level is optional, but a code
 * can only be supplied when every level above it is. This mirrors the public
 * listings filter (available=false — a lead may name a district that has no
 * published listing yet).
 */
class DlsCascade
{
    /**
     * Add a field error when a supplied code does not belong to its parent.
     * Skipped entirely when a basic rule already failed on one of the fields,
     * so the client sees the simpler message first.
     *
     * @param  array<string, mixed>  $input
     */
    public static function validate(Validator $validator, array $input): void
    {
        if ($validator->errors()->hasAny(['governorate_id', 'dls_district', 'village_code', 'basin_number'])) {
            return;
        }

        $governorateId = $input['governorate_id'] ?? null;
        $district = $input['dls_district'] ?? null;
        $villageCode = $input['village_code'] ?? null;
        $basinNumber = $input['basin_number'] ?? null;

        if (blank($district)) {
            if (filled($villageCode) || filled($basinNumber)) {
                $validator->errors()->add('dls_district', __('api.dls_incomplete'));
            }

            return;
        }

        if (blank($governorateId)) {
            $validator->errors()->add('governorate_id', __('api.dls_incomplete'));

            return;
        }

        if (! self::query($governorateId, $district)->exists()) {
            $validator->errors()->add('dls_district', __('api.dls_mismatch'));

            return;
        }

        if (filled($basinNumber) && blank($villageCode)) {
            $validator->errors()->add('village_code', __('api.dls_incomplete'));

            return;
        }

        if (filled($villageCode) && ! self::query($governorateId, $district, $villageCode)->exists()) {
            $validator->errors()->add('village_code', __('api.dls_mismatch'));

            return;
        }

        if (filled($basinNumber) && ! self::query($governorateId, $district, $villageCode, $basinNumber)->exists()) {
            $validator->errors()->add('basin_number', __('api.dls_mismatch'));
        }
    }

    /**
     * Overwrite the client-supplied names with the registry's, so the stored
     * row is always consistent with its codes. A level with no code stays null.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function withNames(array $data): array
    {
        $governorateId = $data['governorate_id'] ?? null;
        $district = $data['dls_district'] ?? null;

        if (blank($governorateId) || blank($district)) {
            return $data;
        }

        $districtRow = self::query($governorateId, $district)->orderBy('id')->first();

        if ($districtRow === null) {
            return $data;
        }

        $data['dls_district'] = $districtRow->district;

        if (filled($data['village_code'] ?? null)) {
            $village = self::query($governorateId, $district)
                ->where('village_code', (int) $data['village_code'])
                ->orderBy('id')
                ->first();

            if ($village !== null) {
                $data['village'] = $village->village;
            }
        }

        if (filled($data['basin_number'] ?? null)) {
            $basin = self::query($governorateId, $district, $data['village_code'] ?? null)
                ->where('basin_number', (int) $data['basin_number'])
                ->orderBy('id')
                ->first();

            if ($basin !== null) {
                $data['basin'] = $basin->basin;
            }
        }

        return $data;
    }

    /**
     * @return Builder<DlsLocation>
     */
    private static function query(mixed $governorateId, string $district, mixed $villageCode = null, mixed $basinNumber = null): Builder
    {
        return DlsLocation::query()
            ->where('governorate_id', (int) $governorateId)
            ->where('district', $district)
            ->when(filled($villageCode), fn (Builder $q) => $q->where('village_code', (int) $villageCode))
            ->when(filled($basinNumber), fn (Builder $q) => $q->where('basin_number', (int) $basinNumber));
    }
}
