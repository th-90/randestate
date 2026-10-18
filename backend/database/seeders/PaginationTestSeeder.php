<?php

namespace Database\Seeders;

use App\Models\Governorate;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Database\Seeder;

/**
 * Bulk listings purely to exercise pagination on the public listings page
 * (12 per page). Deterministic and idempotent like PropertySeeder: keyed on
 * title, a re-seed updates in place. No images or DLS cadastral references —
 * cards render the placeholder, and the listings still appear under the
 * governorate filter.
 */
class PaginationTestSeeder extends Seeder
{
    public function run(): void
    {
        $types = PropertyType::pluck('id', 'name_ar');
        $governorates = Governorate::orderBy('id')->pluck('id');
        $hoods = [
            'الجبيهة', 'صويلح', 'تلاع العلي', 'عبدون', 'الشميساني', 'الدوار السابع',
            'الرصيفة', 'الزرقاء الجديدة', 'إربد', 'السلط', 'مادبا', 'الكرك',
            'العقبة', 'المفرق', 'جرش', 'عجلون', 'الطفيلة', 'معان',
        ];
        $typeNames = ['أرض سكنية', 'أرض تجارية', 'أرض زراعية', 'أرض بنائية', 'أرض استثمار'];

        foreach (range(1, 36) as $i) {
            $govId = $governorates[$i % $governorates->count()];
            $typeName = $typeNames[$i % count($typeNames)];
            $hood = $hoods[$i % count($hoods)];
            // Distinct sizes (137·i mod 4700) keep the titles unique.
            $size = 300 + (137 * $i) % 4700;
            $price = 15000 + (173 * $i) % 380000;
            $title = "أرض {$typeName} {$size} م² في {$hood}";

            Property::updateOrCreate(
                ['title' => $title],
                [
                    'slug' => "pagination-test-{$i}",
                    'description' => "{$title}. مساحة {$size} متر مربع، أرض صافية للبيع. للتفاصيل يرجى التواصل مع مكتب الشركة.",
                    'price' => $price,
                    'size' => $size,
                    'bedrooms' => null,
                    'bathrooms' => null,
                    'property_type_id' => $types[$typeName],
                    'image' => null,
                    'images' => [],
                    'governorate_id' => $govId,
                    'directorate_id' => null,
                    'village' => $hood,
                    'neighborhood' => $hood,
                    'basin' => null,
                    'dls_district' => null,
                    'village_code' => null,
                    'basin_number' => null,
                    'plot_number' => sprintf('%d/%d', $i, 100 + $i),
                    'is_featured' => $i % 7 === 0,
                    'is_published' => true,
                ],
            );
        }
    }
}
