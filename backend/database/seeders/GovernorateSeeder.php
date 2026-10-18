<?php

namespace Database\Seeders;

use App\Models\Directorate;
use App\Models\Governorate;
use Illuminate\Database\Seeder;

/**
 * Seeds Jordan's twelve governorates.
 *
 * Directorates are deliberately NOT seeded in bulk. Jordanian administrative
 * divisions change and the complete per-governorate directorate lists are
 * reference data the operator curates through the Filament panel
 * (Locations → Directorates). Only a small, well-known starter set is seeded
 * so the search filter is not empty on a fresh install.
 */
class GovernorateSeeder extends Seeder
{
    /**
     * @var array<string, array{name_en: string, directorates: list<array{name_ar: string, name_en: string}>}>
     */
    private const GOVERNORATES = [
        'عمّان' => [
            'name_en' => 'Amman',
            'directorates' => [
                ['name_ar' => 'عمّان', 'name_en' => 'Amman'],
                ['name_ar' => 'القويسمة', 'name_en' => 'Quweismeh'],
                ['name_ar' => 'أبو حرين', 'name_en' => 'Abu Hair'],
                ['name_ar' => 'الفحيص', 'name_en' => 'Al Fuhays'],
                ['name_ar' => 'ناعور', 'name_en' => 'Naour'],
                ['name_ar' => 'سحاب', 'name_en' => 'Sahab'],
            ],
        ],
        'الزرقاء' => ['name_en' => 'Zarqa', 'directorates' => [
            ['name_ar' => 'الزرقاء', 'name_en' => 'Zarqa'],
            ['name_ar' => 'الرصيفة', 'name_en' => 'Russeifa'],
        ]],
        'المفرق' => ['name_en' => 'Mafraq', 'directorates' => [
            ['name_ar' => 'المفرق', 'name_en' => 'Mafraq'],
        ]],
        'إربد' => [
            'name_en' => 'Irbid',
            'directorates' => [
                ['name_ar' => 'إربد', 'name_en' => 'Irbid'],
                ['name_ar' => 'الرمثا', 'name_en' => 'Ar-Ramtha'],
            ],
        ],
        'مادبا' => ['name_en' => 'Madaba', 'directorates' => [
            ['name_ar' => 'مادبا', 'name_en' => 'Madaba'],
        ]],
        'الكرك' => ['name_en' => 'Karak', 'directorates' => [
            ['name_ar' => 'الكرك', 'name_en' => 'Karak'],
        ]],
        'الطفيلة' => ['name_en' => 'Tafilah', 'directorates' => [
            ['name_ar' => 'الطفيلة', 'name_en' => 'Tafilah'],
        ]],
        'جرش' => ['name_en' => 'Jerash', 'directorates' => [
            ['name_ar' => 'جرش', 'name_en' => 'Jerash'],
        ]],
        'عجلون' => ['name_en' => 'Ajlun', 'directorates' => [
            ['name_ar' => 'عجلون', 'name_en' => 'Ajlun'],
        ]],
        'البلقاء' => ['name_en' => 'Balqa', 'directorates' => [
            ['name_ar' => 'البلقاء', 'name_en' => 'Balqa'],
        ]],
        'معان' => ['name_en' => "Ma'an", 'directorates' => [
            ['name_ar' => 'معان', 'name_en' => "Ma'an"],
        ]],
        'العقبة' => ['name_en' => 'Aqaba', 'directorates' => [
            ['name_ar' => 'العقبة', 'name_en' => 'Aqaba'],
        ]],
    ];

    public function run(): void
    {
        foreach (self::GOVERNORATES as $nameAr => $data) {
            $governorate = Governorate::updateOrCreate(
                ['name_ar' => $nameAr],
                ['name_en' => $data['name_en']],
            );

            foreach ($data['directorates'] as $directorate) {
                Directorate::updateOrCreate(
                    ['governorate_id' => $governorate->id, 'name_ar' => $directorate['name_ar']],
                    ['name_en' => $directorate['name_en']],
                );
            }
        }
    }
}
