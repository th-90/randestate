<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DirectorateResource;
use App\Http\Resources\GovernorateResource;
use App\Http\Resources\PropertyTypeResource;
use App\Models\Directorate;
use App\Models\DlsLocation;
use App\Models\Governorate;
use App\Models\Property;
use App\Models\PropertyType;
use App\Support\DlsName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocationController extends Controller
{
    public function governorates(Request $request): AnonymousResourceCollection
    {
        // ?available=1 restricts the list to locations that actually have
        // published properties, so the filter never offers a dead end.
        $available = $request->boolean('available');

        return GovernorateResource::collection(
            Governorate::query()
                ->with('directorates')
                ->when($available, fn ($q) => $q->whereHas('properties', fn ($p) => $p->published()))
                ->orderBy('name_ar')
                ->get()
        );
    }

    public function directorates(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
        ]);

        // ?available=1 restricts the list to directorates that actually have
        // published properties, so the filter never offers a dead end.
        $available = $request->boolean('available');

        $directorates = Directorate::query()
            ->when($filters['governorate_id'] ?? null, fn ($q, $id) => $q->where('governorate_id', $id))
            ->when($available, fn ($q) => $q->whereHas('properties', fn ($p) => $p->published()))
            ->orderBy('name_ar')
            ->get();

        return DirectorateResource::collection($directorates);
    }

    public function propertyTypes(Request $request): AnonymousResourceCollection
    {
        // ?available=1 restricts the list to types that actually have
        // published properties, so the filter never offers a dead end —
        // the same rule the location selects below already follow.
        $available = $request->boolean('available');

        return PropertyTypeResource::collection(
            PropertyType::query()
                ->where('is_active', true)
                ->when($available, fn ($q) => $q->whereHas('properties', fn ($p) => $p->published()))
                ->orderBy('name_ar')
                ->get()
        );
    }

    /**
     * DLS cadastral districts for a governorate. Properties store the district
     * name (dls_district), so each option carries the Arabic name as its value
     * plus an English rendering for display.
     *
     * @return JsonResponse<array{district: string, district_en: string}>
     */
    public function dlsDistricts(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'governorate_id' => ['required', 'integer', 'exists:governorates,id'],
        ]);

        // ?available=1 restricts the list to districts that actually have
        // published properties, so the filter never offers a dead end.
        $available = $request->boolean('available');

        $districts = DlsLocation::query()
            ->where('governorate_id', $filters['governorate_id'])
            ->when($available, function ($query) use ($filters): void {
                $query->whereIn('district', Property::query()
                    ->published()
                    ->where('governorate_id', $filters['governorate_id'])
                    ->whereNotNull('dls_district')
                    ->distinct()
                    ->pluck('dls_district'));
            })
            ->distinct()
            ->orderBy('district')
            ->pluck('district')
            ->map(fn (string $district): array => [
                'district' => $district,
                'district_en' => DlsName::toEnglish($district),
            ])
            ->values();

        return response()->json(['data' => $districts]);
    }

    /**
     * DLS villages for a (governorate, district) pair. Village names repeat
     * inside a district, so each option carries its unique village_code —
     * that is what properties store and what the filter matches on.
     *
     * @return JsonResponse<array{village: string, village_code: int, village_en: string}>
     */
    public function dlsVillages(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'governorate_id' => ['required', 'integer', 'exists:governorates,id'],
            'district' => ['required', 'string', 'max:100'],
        ]);

        $available = $request->boolean('available');

        $villages = DlsLocation::query()
            ->where('governorate_id', $filters['governorate_id'])
            ->where('district', $filters['district'])
            ->when($available, function ($query) use ($filters): void {
                $query->whereIn('village_code', Property::query()
                    ->published()
                    ->where('governorate_id', $filters['governorate_id'])
                    ->where('dls_district', $filters['district'])
                    ->whereNotNull('village_code')
                    ->distinct()
                    ->pluck('village_code'));
            })
            ->distinct()
            ->orderBy('village')
            ->get(['village', 'village_code'])
            ->map(fn (DlsLocation $row): array => [
                'village' => $row->village,
                'village_code' => $row->village_code,
                'village_en' => DlsName::toEnglish($row->village),
            ])
            ->values();

        return response()->json(['data' => $villages]);
    }

    /**
     * DLS basins for a (governorate, district, village) triple. Basin names
     * repeat inside a village, so each option carries its basin_number.
     *
     * @return JsonResponse<array{basin: string, basin_number: int, basin_en: string}>
     */
    public function dlsBasins(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'governorate_id' => ['required', 'integer', 'exists:governorates,id'],
            'district' => ['required', 'string', 'max:100'],
            'village_code' => ['required', 'integer'],
        ]);

        $available = $request->boolean('available');

        $basins = DlsLocation::query()
            ->where('governorate_id', $filters['governorate_id'])
            ->where('district', $filters['district'])
            ->where('village_code', $filters['village_code'])
            ->when($available, function ($query) use ($filters): void {
                $query->whereIn('basin_number', Property::query()
                    ->published()
                    ->where('governorate_id', $filters['governorate_id'])
                    ->where('dls_district', $filters['district'])
                    ->where('village_code', $filters['village_code'])
                    ->whereNotNull('basin_number')
                    ->distinct()
                    ->pluck('basin_number'));
            })
            ->distinct()
            ->orderBy('basin')
            ->get(['basin', 'basin_number'])
            ->map(fn (DlsLocation $row): array => [
                'basin' => $row->basin,
                'basin_number' => $row->basin_number,
                'basin_en' => DlsName::toEnglish($row->basin),
            ])
            ->values();

        return response()->json(['data' => $basins]);
    }
}
