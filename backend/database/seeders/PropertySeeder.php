<?php

namespace Database\Seeders;

use App\Models\Directorate;
use App\Models\DlsLocation;
use App\Models\Governorate;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Database\Seeder;

/**
 * Demo listings for a fresh install: 10 land plots, so the public browse and
 * detail pages have real-looking content (the FAQ and contact pages are
 * already covered by the other seeders).
 *
 * Fully deterministic — fixed slugs, titles and prices — and idempotent
 * (keyed on title, a re-seed updates in place). Cover and gallery paths point
 * at frontend/public/properties/p{n}-{v}.webp (WebP since the 2026-10-15 D3
 * decision); keep that numbering in sync with the image generator —
 * scripts/generate_demo_images.py — which writes the base and its -480
 * srcset sibling together.
 */
class PropertySeeder extends Seeder
{
    /**
     * kind drives which image style the generator draws ('building' | 'land').
     *
     * @var list<array{slug: string, kind: string, type: string, title: string,
     *     price: int, size: int, beds: int|null, baths: int|null,
     *     featured: bool, views: int, gov: string, hood: string,
     *     lat: float|null, lng: float|null}>
     *
     * lat/lng are APPROXIMATE neighborhood centers for demo purposes only —
     * replace with exact plot coordinates via the admin panel.
     */
    private const LISTINGS = [
        // ---- buildings ----
        ['slug' => 'apartment-sweifieh-3br', 'kind' => 'building', 'type' => 'شقة', 'title' => 'شقة 3 غرف للبيع في الصويفية', 'price' => 95000, 'size' => 165, 'beds' => 3, 'baths' => 2, 'featured' => true, 'views' => 1840, 'gov' => 'عمّان', 'hood' => 'الصويفية'],
        ['slug' => 'apartment-dowar7-4br', 'kind' => 'building', 'type' => 'شقة', 'title' => 'شقة تمليك 4 غرف في الدوار السابع', 'price' => 132000, 'size' => 210, 'beds' => 4, 'baths' => 3, 'featured' => false, 'views' => 960, 'gov' => 'عمّان', 'hood' => 'الدوار السابع'],
        ['slug' => 'apartment-salt-180m2', 'kind' => 'building', 'type' => 'شقة', 'title' => 'شقة عائلية مساحة 180 م² في السلط', 'price' => 78000, 'size' => 180, 'beds' => 3, 'baths' => 2, 'featured' => false, 'views' => 540, 'gov' => 'البلقاء', 'hood' => 'السلط'],
        ['slug' => 'apartment-aqaba-seaview', 'kind' => 'building', 'type' => 'شقة', 'title' => 'شقة بإطلالة بحرية في العقبة', 'price' => 155000, 'size' => 140, 'beds' => 2, 'baths' => 2, 'featured' => true, 'views' => 1420, 'gov' => 'العقبة', 'hood' => 'العقبة'],
        ['slug' => 'apartment-russeifa-2br', 'kind' => 'building', 'type' => 'شقة', 'title' => 'شقة 2 غرف للبيع في الرصيفة', 'price' => 52000, 'size' => 110, 'beds' => 2, 'baths' => 1, 'featured' => false, 'views' => 310, 'gov' => 'الزرقاء', 'hood' => 'الرصيفة'],
        ['slug' => 'villa-abdoun-400m2', 'kind' => 'building', 'type' => 'فيلا', 'title' => 'فيلا مستقلة 400 م² في عبدون', 'price' => 485000, 'size' => 400, 'beds' => 5, 'baths' => 4, 'featured' => true, 'views' => 2760, 'gov' => 'عمّان', 'hood' => 'عبدون'],
        ['slug' => 'villa-fuhais-pool', 'kind' => 'building', 'type' => 'فيلا', 'title' => 'فيلا مع مسبح في الفحيص', 'price' => 620000, 'size' => 520, 'beds' => 6, 'baths' => 5, 'featured' => false, 'views' => 1980, 'gov' => 'عمّان', 'hood' => 'الفحيص'],
        ['slug' => 'villa-irbid-new', 'kind' => 'building', 'type' => 'فيلا', 'title' => 'فيلا دورين في إربد الجديدة', 'price' => 265000, 'size' => 300, 'beds' => 4, 'baths' => 3, 'featured' => false, 'views' => 870, 'gov' => 'إربد', 'hood' => 'إربد الجديدة'],
        ['slug' => 'villa-tla-alali', 'kind' => 'building', 'type' => 'فيلا', 'title' => 'فيلا فاخرة في تلاع العلي', 'price' => 390000, 'size' => 350, 'beds' => 5, 'baths' => 4, 'featured' => true, 'views' => 1630, 'gov' => 'عمّان', 'hood' => 'تلاع العلي'],
        ['slug' => 'house-sweileh-duplex', 'kind' => 'building', 'type' => 'منزل', 'title' => 'منزل مؤلّف دورين في صويلح', 'price' => 185000, 'size' => 260, 'beds' => 4, 'baths' => 3, 'featured' => false, 'views' => 720, 'gov' => 'عمّان', 'hood' => 'صويلح'],
        ['slug' => 'house-jerash-old', 'kind' => 'building', 'type' => 'منزل', 'title' => 'منزل قديم مع أرض 250 م² في جرش', 'price' => 96000, 'size' => 250, 'beds' => 3, 'baths' => 2, 'featured' => false, 'views' => 410, 'gov' => 'جرش', 'hood' => 'جرش'],
        ['slug' => 'house-zarqa-family', 'kind' => 'building', 'type' => 'منزل', 'title' => 'منزل عائلي في الزرقاء الجديدة', 'price' => 110000, 'size' => 220, 'beds' => 3, 'baths' => 2, 'featured' => false, 'views' => 580, 'gov' => 'الزرقاء', 'hood' => 'الزرقاء الجديدة'],
        ['slug' => 'office-shmeisani', 'kind' => 'building', 'type' => 'مكتب', 'title' => 'مكتب تجاري للبيع في الشميساني', 'price' => 145000, 'size' => 120, 'beds' => null, 'baths' => 1, 'featured' => false, 'views' => 640, 'gov' => 'عمّان', 'hood' => 'الشميساني'],
        ['slug' => 'office-jubeiha', 'kind' => 'building', 'type' => 'مكتب', 'title' => 'مكتب إداري مجهز في الجبيهة', 'price' => 168000, 'size' => 135, 'beds' => null, 'baths' => 1, 'featured' => false, 'views' => 505, 'gov' => 'عمّان', 'hood' => 'الجبيهة'],
        // ---- lands ----
        ['slug' => 'land-jubeiha-750', 'kind' => 'land', 'type' => 'أرض سكنية', 'title' => 'أرض سكنية 750 م² للبيع في الجبيهة', 'price' => 68000, 'size' => 750, 'beds' => null, 'baths' => null, 'featured' => false, 'views' => 480, 'gov' => 'عمّان', 'hood' => 'الجبيهة', 'lat' => 32.033, 'lng' => 35.873],
        ['slug' => 'land-sweileh-1000', 'kind' => 'land', 'type' => 'أرض سكنية', 'title' => 'أرض سكنية 1000 م² في صويلح', 'price' => 92000, 'size' => 1000, 'beds' => null, 'baths' => null, 'featured' => true, 'views' => 1150, 'gov' => 'عمّان', 'hood' => 'صويلح', 'lat' => 32.033, 'lng' => 35.833],
        ['slug' => 'land-russeifa-commercial', 'kind' => 'land', 'type' => 'أرض تجارية', 'title' => 'أرض تجارية 500 م² على شارع رئيسي', 'price' => 185000, 'size' => 500, 'beds' => null, 'baths' => null, 'featured' => true, 'views' => 1310, 'gov' => 'الزرقاء', 'hood' => 'الرصيفة', 'lat' => 32.017, 'lng' => 36.046],
        ['slug' => 'land-ramtha-building', 'kind' => 'land', 'type' => 'أرض بنائية', 'title' => 'أرض بنائية 900 م² في الرمثا', 'price' => 74000, 'size' => 900, 'beds' => null, 'baths' => null, 'featured' => false, 'views' => 390, 'gov' => 'إربد', 'hood' => 'الرمثا', 'lat' => 32.559, 'lng' => 36.008],
        ['slug' => 'land-mafraq-farm', 'kind' => 'land', 'type' => 'أرض زراعية', 'title' => 'أرض زراعية 5000 م² في المفرق', 'price' => 22000, 'size' => 5000, 'beds' => null, 'baths' => null, 'featured' => false, 'views' => 210, 'gov' => 'المفرق', 'hood' => 'المفرق', 'lat' => 32.340, 'lng' => 36.202],
        ['slug' => 'land-karak-residential', 'kind' => 'land', 'type' => 'أرض سكنية', 'title' => 'أرض سكنية 650 م² في الكرك', 'price' => 31000, 'size' => 650, 'beds' => null, 'baths' => null, 'featured' => false, 'views' => 175, 'gov' => 'الكرك', 'hood' => 'الكرك', 'lat' => 31.185, 'lng' => 35.705],
        ['slug' => 'land-aqaba-investment', 'kind' => 'land', 'type' => 'أرض استثمار', 'title' => 'أرض استثمار 8000 م² قرب العقبة', 'price' => 420000, 'size' => 8000, 'beds' => null, 'baths' => null, 'featured' => true, 'views' => 980, 'gov' => 'العقبة', 'hood' => 'وادي رم', 'lat' => 29.583, 'lng' => 35.417],
        ['slug' => 'land-madaba-commercial', 'kind' => 'land', 'type' => 'أرض تجارية', 'title' => 'أرض تجارية 400 م² في وسط مادبا', 'price' => 130000, 'size' => 400, 'beds' => null, 'baths' => null, 'featured' => false, 'views' => 260, 'gov' => 'مادبا', 'hood' => 'مادبا', 'lat' => 31.717, 'lng' => 35.794],
        ['slug' => 'land-tafilah-farm', 'kind' => 'land', 'type' => 'أرض زراعية', 'title' => 'أرض زراعية 10000 م² في الطفيلة', 'price' => 45000, 'size' => 10000, 'beds' => null, 'baths' => null, 'featured' => false, 'views' => 145, 'gov' => 'الطفيلة', 'hood' => 'الطفيلة', 'lat' => 30.837, 'lng' => 35.604],
        ['slug' => 'land-maan-building', 'kind' => 'land', 'type' => 'أرض بنائية', 'title' => 'أرض بنائية 1200 م² في معان', 'price' => 56000, 'size' => 1200, 'beds' => null, 'baths' => null, 'featured' => false, 'views' => 230, 'gov' => 'معان', 'hood' => 'معان', 'lat' => 30.196, 'lng' => 35.734],
    ];

    public function run(): void
    {
        $types = PropertyType::pluck('id', 'name_ar');
        $governorates = Governorate::pluck('id', 'name_ar');
        // Fallback keeps the seed working if a hand-written gov name drifts.
        $allGovernorates = Governorate::orderBy('id')->pluck('id');

        foreach (self::LISTINGS as $i => $row) {
            // Demo data is land-only. Buildings stay in LISTINGS so the land
            // entries keep their image numbering (p15-p24) and DLS picks.
            if ($row['kind'] !== 'land') {
                continue;
            }

            $n = $i + 1;
            $isLand = $row['kind'] === 'land';
            $govId = $governorates[$row['gov']] ?? $allGovernorates[$i % $allGovernorates->count()];
            $typeId = $types[$row['type']] ?? throw new \RuntimeException("Unknown property type: {$row['type']}");

            // DLS cadastral reference for the governorate — deterministic pick
            // by listing index so a re-seed is stable. Gives the public DLS
            // filter (governorate → district → village → basin) real data to
            // offer instead of an empty cascade. Neighborhood comes from the
            // same registry row so the admin edit form can rebuild the full
            // cascade (a name without its number leaves prefillDls empty).
            $dlsRows = DlsLocation::where('governorate_id', $govId)
                ->orderBy('district')
                ->orderBy('village')
                ->orderBy('basin')
                ->get(['district', 'village', 'village_code', 'basin', 'basin_number', 'neighborhood', 'neighborhood_number']);

            $dls = $dlsRows[$i % max(1, $dlsRows->count())] ?? null;

            // Cards render governorate — directorate — DLS district — village —
            // basin — neighborhood, so the locality stays in neighborhood and
            // the cadastral names come from the DLS registry; directorate is
            // set only on an exact name match (e.g. الرصيفة/الرصيفة) — otherwise
            // null rather than a wrong district.
            $directorateId = Directorate::where('governorate_id', $govId)
                ->where('name_ar', $row['hood'])
                ->value('id');

            $detail = "مساحة {$row['size']} متر مربع";
            if ($row['beds'] !== null) {
                $detail .= "، {$row['beds']} غرف نوم و{$row['baths']} حمامات";
            }

            $description = $isLand
                ? "{$row['title']}. {$detail}، أرض صافية وخالية من العوائق في {$row['hood']}، {$row['gov']}، مناسبة للاستثمار أو البناء. للتفاصيل يرجى التواصل مع مكتب الشركة."
                : "{$row['title']}. {$detail}، قريب من الخدمات والمرافق الرئيسية في {$row['gov']}. للتفاصيل يرجى التواصل مع مكتب الشركة.";

            $property = Property::updateOrCreate(
                ['title' => $row['title']],
                [
                    'slug' => $row['slug'],
                    'description' => $description,
                    'price' => $row['price'],
                    'size' => $row['size'],
                    'bedrooms' => $row['beds'],
                    'bathrooms' => $row['baths'],
                    'property_type_id' => $typeId,
                    'image' => "/properties/p{$n}-1.webp",
                    'images' => ["/properties/p{$n}-2.webp", "/properties/p{$n}-3.webp"],
                    'governorate_id' => $govId,
                    'directorate_id' => $directorateId,
                    'village' => $dls?->village ?? $row['hood'],
                    'neighborhood' => $dls?->neighborhood ?? $row['hood'],
                    'neighborhood_number' => $dls?->neighborhood_number,
                    'basin' => $dls?->basin,
                    'dls_district' => $dls?->district,
                    'village_code' => $dls?->village_code,
                    'basin_number' => $dls?->basin_number,
                    'plot_number' => $isLand ? sprintf('%d/%d', $n, 40 + $n) : null,
                    'latitude' => $row['lat'],
                    'longitude' => $row['lng'],
                    'is_featured' => $row['featured'],
                    'is_published' => true,
                ],
            );

            // views_count is outside $fillable (mass-assignment guard), so it
            // needs forceFill; only write when it actually differs.
            if ((int) $property->views_count !== $row['views']) {
                $property->forceFill(['views_count' => $row['views']])->save();
            }
        }
    }
}
