<?php

/*
|--------------------------------------------------------------------------
| Arabic validation messages
|--------------------------------------------------------------------------
|
| The site is Arabic-only (APP_LOCALE=ar). Without this file Laravel falls
| back to its built-in English strings, so every 422 the public API returns
| would mix English messages under Arabic field labels.
|
| Only the rules actually used by the public API are translated here; add
| more as the rule set grows.
*/

return [

    'required' => 'حقل :attribute مطلوب.',
    'string' => 'يجب أن يكون :attribute نصاً.',
    'email' => 'يجب أن يكون :attribute بريداً إلكترونياً صالحاً.',
    'integer' => 'يجب أن يكون :attribute رقماً صحيحاً.',
    'numeric' => 'يجب أن يكون :attribute رقماً.',
    'min' => [
        'numeric' => 'يجب أن يكون :attribute على الأقل :min.',
        'integer' => 'يجب أن يكون :attribute على الأقل :min.',
    ],
    'max' => [
        'numeric' => 'يجب ألا يتجاوز :attribute :max.',
        'integer' => 'يجب ألا يتجاوز :attribute :max.',
    ],
    'exists' => ':attribute المحدد غير موجود.',
    'in' => 'القيمة المحددة لـ :attribute غير صالحة.',

    'attributes' => [
        'first_name' => 'الاسم الأول',
        'last_name' => 'اسم العائلة',
        'email' => 'البريد الإلكتروني',
        'phone' => 'رقم الهاتف',
        'subject' => 'الموضوع',
        'message' => 'الرسالة',
        'property_type_id' => 'نوع الأرض',
        'location' => 'الموقع',
        'size' => 'المساحة',
        'bedrooms' => 'غرف النوم',
        'bathrooms' => 'الحمامات',
        'service_type' => 'نوع الخدمة',
        'min_price' => 'السعر الأدنى',
        'max_price' => 'السعر الأقصى',
        'min_size' => 'المساحة الأدنى',
        'max_size' => 'المساحة القصوى',
        'governorate_id' => 'المحافظة',
        'directorate_id' => 'القضاء / المديرية',
        'dls_district' => 'المنطقة',
        'village_code' => 'القرية',
        'basin_number' => 'الحوض',
        'plot_number' => 'رقم القطعة',
        'sort' => 'الترتيب',
        'per_page' => 'عدد النتائج في الصفحة',
    ],

];
