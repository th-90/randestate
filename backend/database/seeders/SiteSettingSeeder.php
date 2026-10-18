<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const DEFAULTS = [
        'footer_tagline' => 'الأراضي في الأردن',
        'company_name' => 'شركة رند للإستثمار العقاري و تطويره',
        'contact_phone' => '+962 6 5826440',      // office
        'contact_phone2' => '+962 79 5566030',    // mobile
        'contact_email' => 'randestate@hotmail.com',
        'contact_address' => "الصويفية - مجمع فرح التجاري - الطابق الثاني\nص.ب 37 عمان 11831 الأردن",
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            SiteSetting::updateOrCreate(
                ['setting_key' => $key],
                ['setting_value' => $value],
            );
        }
    }
}
