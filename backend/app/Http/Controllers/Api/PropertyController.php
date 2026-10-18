<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PropertyController extends Controller
{
    /**
     * Sort keys are allow-listed because bindings do not protect identifiers.
     *
     * Values are [column, direction] pairs. Laravel's orderBy() does NOT strip a
     * leading '-' from a column name: passing '-price' emits `order by "-price"`
     * and sorts on a constant, which returns arbitrary rows on SQLite and raises
     * `Unknown column` on MySQL.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const SORTS = [
        'newest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'price_asc' => ['price', 'asc'],
        'price_desc' => ['price', 'desc'],
        'size_asc' => ['size', 'asc'],
        'size_desc' => ['size', 'desc'],
        'popular' => ['views_count', 'desc'],
    ];

    public function index(Request $request): AnonymousResourceCollection
    {
        // Accept both ?property_type_id=1 (legacy single) and the multi-select
        // form ?property_type_id[]=1&property_type_id[]=2.
        if ($request->has('property_type_id') && ! is_array($request->input('property_type_id'))) {
            $request->merge(['property_type_id' => [$request->input('property_type_id')]]);
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'directorate_id' => ['nullable', 'integer', 'exists:directorates,id'],
            'dls_district' => ['nullable', 'string', 'max:100'],
            'village_code' => ['nullable', 'integer'],
            'basin_number' => ['nullable', 'integer'],
            'property_type_id' => ['nullable', 'array'],
            'property_type_id.*' => ['integer', 'exists:property_types,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_size' => ['nullable', 'integer', 'min:0'],
            'max_size' => ['nullable', 'integer', 'min:0'],
            'sort' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        // Unknown sort keys fall back to newest rather than reaching the SQL layer.
        [$sortColumn, $sortDirection] = self::SORTS[$filters['sort'] ?? 'newest'] ?? self::SORTS['newest'];

        $properties = Property::query()
            ->published()
            ->search($filters['search'] ?? null)
            ->when($filters['governorate_id'] ?? null, fn ($q, $id) => $q->where('governorate_id', $id))
            ->when($filters['directorate_id'] ?? null, fn ($q, $id) => $q->where('directorate_id', $id))
            ->when($filters['dls_district'] ?? null, fn ($q, $d) => $q->where('dls_district', $d))
            ->when($filters['village_code'] ?? null, fn ($q, $c) => $q->where('village_code', $c))
            ->when($filters['basin_number'] ?? null, fn ($q, $b) => $q->where('basin_number', $b))
            ->when($filters['property_type_id'] ?? null, fn ($q, $ids) => $q->whereIn('property_type_id', $ids))
            ->when($filters['min_price'] ?? null, fn ($q, $v) => $q->where('price', '>=', $v))
            ->when($filters['max_price'] ?? null, fn ($q, $v) => $q->where('price', '<=', $v))
            ->when($filters['min_size'] ?? null, fn ($q, $v) => $q->where('size', '>=', $v))
            ->when($filters['max_size'] ?? null, fn ($q, $v) => $q->where('size', '<=', $v))
            ->with(['propertyType', 'governorate', 'directorate'])
            ->orderBy($sortColumn, $sortDirection)
            // Unique tiebreaker: without it, offset pagination can repeat or skip
            // rows whenever the sort column ties (many listings share a price).
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 12)
            ->withQueryString();

        return PropertyResource::collection($properties);
    }

    /**
     * Largest price and size among published properties, so the frontend can
     * size its filter sliders to the real data range. A slider thumb sitting
     * at these values means "no limit".
     */
    public function filterMeta(): JsonResponse
    {
        return response()->json([
            'max_price' => (int) Property::query()->published()->max('price'),
            'max_size' => (int) Property::query()->published()->max('size'),
        ]);
    }

    public function featured(): AnonymousResourceCollection
    {
        $properties = Property::query()
            ->published()
            ->featured()
            ->with(['propertyType', 'governorate', 'directorate'])
            ->latest()
            ->limit(6)
            ->get();

        return PropertyResource::collection($properties);
    }

    public function show(Property $property): PropertyResource
    {
        abort_unless($property->is_published, 404);

        return new PropertyResource($property->load(['propertyType', 'governorate', 'directorate']));
    }

    /**
     * View counting lives on a POST so the read path stays side-effect free
     * (cacheable, retryable). The frontend reports once per slug per session.
     */
    public function recordView(Property $property): JsonResponse
    {
        abort_unless($property->is_published, 404);

        $property->increment('views_count');

        return response()->json(['message' => 'ok']);
    }
}
