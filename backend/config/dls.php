<?php

return [

    // First cell of the xlsx header row (the data rows start below it).
    'header' => 'اسم المحافظه',

    /*
    |--------------------------------------------------------------------------
    | DLS governorate → site governorate
    |--------------------------------------------------------------------------
    |
    | The DLS file labels governorates its own way ('محافظة العاصمة'); the
    | public search filters key on the site's governorates.name_ar. Import
    | resolves one into the other through this map. Arabic lives here (config)
    | rather than in app code, matching the project's language-invariant rule.
    |
    */

    'governorate_map' => [
        'محافظة العاصمة' => 'عمّان',
        'محافظة اربد' => 'إربد',
        'محافظة الزرقاء' => 'الزرقاء',
        'محافظة البلقاء' => 'البلقاء',
        'محافظة المفرق' => 'المفرق',
        'محافظة الكرك' => 'الكرك',
        'محافظة الطفيلة' => 'الطفيلة',
        'محافظة معان' => 'معان',
        'محافظة مادبا' => 'مادبا',
        'محافظة جرش' => 'جرش',
        'محافظة عجلون' => 'عجلون',
        'محافظة العقبة' => 'العقبة',
    ],

    /*
    |--------------------------------------------------------------------------
    | ArcGIS coordinate-service credentials
    |--------------------------------------------------------------------------
    |
    | DLS now requires a token for the parcel services; anonymous queries are
    | rejected with "Token Required". When a username/password are configured we
    | exchange them for a short-lived token (see App\Support\DlsCoordinates) and
    | attach it to every query. Left empty, requests go out anonymously — which
    | DLS currently rejects, so the admin form says so plainly instead of
    | blaming the reference.
    |
    */

    'coordinates' => [
        'token_url' => env('DLS_TOKEN_URL', 'https://maps.dls.gov.jo/arcgis/tokens/generateToken'),
        'username' => env('DLS_USERNAME'),
        'password' => env('DLS_PASSWORD'),
    ],
];
