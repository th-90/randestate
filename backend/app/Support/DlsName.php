<?php

namespace App\Support;

/**
 * Renders DLS cadastral names (districts, villages, basins, neighborhoods) in
 * English. The DLS registry is Arabic-only, so this is a mechanical
 * word-translation + transliteration — deliberately not official names.
 * Common geographic words are translated (اراضي → Lands, جنوب → South …);
 * everything else is transliterated letter-by-letter (عمان → Amman).
 *
 * OVERRIDES holds polished renderings for well-known names and for the names
 * the site actually shows, where the mechanical output would be hard to read.
 * ponytail: names outside OVERRIDES get raw transliteration (e.g. ظهر الطهطور
 * → Zhr Al-Thtwr). If the site grows, extend OVERRIDES or swap in a real
 * translation source; the API contract (…_en fields) stays the same.
 */
final class DlsName
{
    /** Full-name overrides: well-known names and names in active use. */
    private const OVERRIDES = [
        // Governorate names, which repeat throughout the registry.
        'عمان' => 'Amman',
        'الزرقاء' => 'Zarqa',
        'البلقاء' => 'Balqa',
        'مادبا' => 'Madaba',
        'الكرك' => 'Karak',
        'معان' => "Ma'an",
        'جرش' => 'Jerash',
        'عجلون' => 'Ajloun',
        'المفرق' => 'Mafraq',
        // Districts in active use.
        'اراضي عمان' => 'Amman Lands',
        'اراضي الزرقاء' => 'Zarqa Lands',
        'اراضي اربد' => 'Irbid Lands',
        'اراضي البادية الشمالية' => 'Northern Badia Lands',
        'اراضي الرصيفه' => 'Russeifa Lands',
        'اراضي الشوبك' => 'Shoubak Lands',
        'اراضي الطفيله' => 'Tafilah Lands',
        'اراضي العقبه' => 'Aqaba Lands',
        'اراضي القصر' => 'Qasr Lands',
        'اراضي جنوب عمان' => 'South Amman Lands',
        'اراضي ذيبان' => 'Dhiban Lands',
        // Villages in active use.
        'ابو علندا' => 'Abu Alanda',
        'اربد' => 'Irbid',
        'اريحا' => 'Ariha',
        'الاشرفيه' => 'Al-Ashrafiya',
        'الجديده' => 'Al-Jadida',
        'الحسا' => 'Al-Hasa',
        'الدير' => 'Al-Deir',
        'الراشديه' => 'Al-Rashidiya',
        'الشوبك' => 'Shoubak',
        'الماضونة' => 'Al-Madhuna',
        // Basins in active use.
        'الادعم' => 'Al-Adaam',
        'الحميرا الغربية' => 'Western Humayra',
        'الدهاميه' => 'Al-Dihamiya',
        'الدهن' => 'Al-Dahn',
        'الرياسين' => 'Al-Riyasin',
        'الزانية' => 'Al-Zaniya',
        'الشرابي الغربي' => 'Western Shurabi',
        'الشركات' => 'Al-Sharikat',
        'الميدان' => 'Al-Midan',
        'تلعة الشخانبه' => "Tal'at Al-Shakhanba",
        'سقي الغشام' => 'Saqi Al-Ghasham',
        // Well-known Amman basin.
        'عرجان' => 'Arjan',
    ];

    /** Common geographic words and well-known city names translated as a whole. */
    private const WORDS = [
        'اراضي' => 'Lands',
        'محافظة' => 'Governorate',
        'جنوب' => 'South',
        'شمال' => 'North',
        'شمالي' => 'Northern',
        'شمالية' => 'Northern',
        'غربي' => 'Western',
        'غربية' => 'Western',
        'شرقي' => 'Eastern',
        'شرقية' => 'Eastern',
        'وسط' => 'Central',
        // Definite adjective forms (اللويبدة الشمالي → … Northern, not Al-Northern).
        'الشمالي' => 'Northern',
        'الشمالية' => 'Northern',
        'الغربي' => 'Western',
        'الغربية' => 'Western',
        'الشرقي' => 'Eastern',
        'الشرقية' => 'Eastern',
        'الجنوبي' => 'Southern',
        'الجنوبية' => 'Southern',
        'وادي' => 'Wadi',
        'عين' => 'Ain',
        'ابو' => 'Abu',
        'ام' => 'Umm',
        'بني' => 'Bani',
        'تلعة' => "Tal'at",
        'سقي' => 'Saqi',
        'جبل' => 'Jabal',
        'خربة' => 'Khirbat',
        'دير' => 'Deir',
        'بيت' => 'Bayt',
        'راس' => 'Ras',
        'البادية' => 'Badia',
        // Well-known cities whose ع-initial would otherwise be dropped.
        'عمان' => 'Amman',
        'عجلون' => 'Ajloun',
        'السلط' => 'Salt',
    ];

    /** Arabic letter → Latin. Digraphs first so 'ش' wins over 'س'+'ه'. */
    private const LETTERS = [
        'ش' => 'sh', 'ث' => 'th', 'خ' => 'kh', 'ذ' => 'dh', 'غ' => 'gh',
        'ا' => 'a', 'أ' => 'a', 'إ' => 'a', 'آ' => 'a', 'ب' => 'b', 'ت' => 't',
        'ج' => 'j', 'ح' => 'h', 'د' => 'd', 'ر' => 'r', 'ز' => 'z', 'س' => 's',
        'ص' => 's', 'ض' => 'd', 'ط' => 't', 'ظ' => 'z', 'ع' => "'", 'ف' => 'f',
        'ق' => 'q', 'ك' => 'k', 'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'ه' => 'h',
        'و' => 'w', 'ي' => 'y', 'ى' => 'a', 'ة' => 'a', 'ء' => "'", 'ؤ' => 'w', 'ئ' => 'y',
    ];

    public static function toEnglish(string $arabic): string
    {
        $name = trim($arabic);

        if ($name === '') {
            return '';
        }

        if (isset(self::OVERRIDES[$name])) {
            return self::OVERRIDES[$name];
        }

        $parts = [];
        foreach (preg_split('/\s+/u', $name) ?: [] as $word) {
            $parts[] = self::translateWord($word);
        }

        return implode(' ', array_filter($parts));
    }

    private static function translateWord(string $word): string
    {
        if (isset(self::WORDS[$word])) {
            return self::WORDS[$word];
        }

        // Definite article: ال + stem → Al-Stem (Al-Jadida, Al-Hasa). The
        // stem itself may be a known word (العين → Al-Ain, not Al-Yn).
        if (str_starts_with($word, 'ال') && mb_strlen($word) > 2) {
            $stem = mb_substr($word, 2);
            $rendered = self::WORDS[$stem] ?? ucfirst(self::transliterate($stem));

            return $rendered === '' ? 'Al' : 'Al-'.$rendered;
        }

        $transliterated = self::transliterate($word);

        return $transliterated === '' ? '' : ucfirst($transliterated);
    }

    private static function transliterate(string $word): string
    {
        $out = '';
        foreach (mb_str_split($word) as $char) {
            $out .= self::LETTERS[$char] ?? '';
        }

        // A leading ع (ayn) is silent in English renderings (Amman, not 'Amman).
        return ltrim($out, "'");
    }
}
