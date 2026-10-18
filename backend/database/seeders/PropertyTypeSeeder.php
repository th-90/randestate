<?php

namespace Database\Seeders;

use App\Models\PropertyType;
use Illuminate\Database\Seeder;

class PropertyTypeSeeder extends Seeder
{
    /**
     * @var list<array{name_ar: string, name_en: string}>
     */
    private const TYPES = [
        ['name_ar' => 'أرض سكنية', 'name_en' => 'Residential land'],
        ['name_ar' => 'أرض تجارية', 'name_en' => 'Commercial land'],
        ['name_ar' => 'أرض زراعية', 'name_en' => 'Agricultural land'],
        ['name_ar' => 'أرض صناعية', 'name_en' => 'Industrial land'],
        ['name_ar' => 'أرض بنائية', 'name_en' => 'Building land'],
        ['name_ar' => 'أرض استثمار', 'name_en' => 'Investment land'],
        ['name_ar' => 'أرض زراعة', 'name_en' => 'Cultivated land'],
        // Buildings — the company lists properties as well as land, and the
        // demo listings in PropertySeeder need both kinds (admin can add or
        // deactivate types from the Filament panel as usual).
        ['name_ar' => 'شقة', 'name_en' => 'Apartment'],
        ['name_ar' => 'فيلا', 'name_en' => 'Villa'],
        ['name_ar' => 'منزل', 'name_en' => 'House'],
        ['name_ar' => 'مكتب', 'name_en' => 'Office'],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $type) {
            PropertyType::updateOrCreate(
                ['name_ar' => $type['name_ar']],
                ['name_en' => $type['name_en'], 'is_active' => true],
            );
        }
    }
}
