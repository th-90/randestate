<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin panel — Arabic copy
    |--------------------------------------------------------------------------
    | Mirror of en/admin.php — every key must exist in both files. Nav-group
    | and stat wording comes from the ux-designer copy deck (§6 of
    | audits/2026-10-08-ux-designer-admin-sidebar-spec.md); switcher wording
    | is copied from frontend/src/lib/i18n.tsx so admin and site speak alike.
    */

    'nav' => [
        'listings' => 'العقارات',
        'locations' => 'المحافظات',
        'leads' => 'العملاء المحتملون',
        'settings' => 'الإعدادات',
    ],

    'nav_items' => [
        'property' => 'العقارات',
        'contact' => 'رسائل التواصل',
        'directorate' => 'المديريات',
        'entrustment' => 'عروض الأراضي',
        'governorate' => 'المحافظات',
        'newsletter' => 'مشتركو النشرة',
        'property_request' => 'طلبات العقارات',
        'property_type' => 'أنواع العقارات',
        'site_setting' => 'إعدادات الموقع',
    ],

    'models' => [
        'property' => 'عقار',
        'properties' => 'العقارات',
        'contact' => 'رسالة',
        'contacts' => 'رسائل',
        'directorate' => 'مديرية',
        'directorates' => 'المديريات',
        'entrustment' => 'عرض أرض',
        'entrustments' => 'عروض الأراضي',
        'governorate' => 'محافظة',
        'governorates' => 'المحافظات',
        'newsletter' => 'مشترك',
        'newsletters' => 'المشتركون',
        'property_request' => 'طلب عقار',
        'property_requests' => 'طلبات العقارات',
        'property_type' => 'نوع عقار',
        'property_types' => 'أنواع العقارات',
        'site_setting' => 'إعداد موقع',
        'site_settings' => 'إعدادات الموقع',
    ],

    'band' => [
        'eyebrow' => 'لوحة تحكم رند',
        'welcome' => 'مرحباً بعودتك، :name',
        'tagline' => 'أدِر العقارات والعملاء والإعدادات من مكان واحد.',
    ],

    'stats' => [
        'new_count' => ':count جديد',
        'listings' => 'العقارات',
        'published_count' => ':count منشور',
        'featured' => 'المميزة',
        'featured_desc' => 'تظهر في الصفحة الرئيسية',
        'contacts' => 'جهات الاتصال',
        'contacts_desc' => 'استفسارات من الموقع',
        'requests' => 'طلبات العقارات',
        'requests_desc' => 'طلبات بحث من الزوار',
        'entrustments' => 'التوكيلات',
        'entrustments_desc' => 'عروض التوكيل',
        'subscribers' => 'المشتركون',
        'subscribers_desc' => 'قائمة النشرة البريدية',
    ],

    'table' => [
        'recent' => 'أحدث العقارات',
        'id' => 'الرقم',
        'photo' => 'صورة',
        'title' => 'العنوان',
        'type' => 'النوع',
        'governorate' => 'المحافظة',
        'price' => 'السعر',
        'status' => 'الحالة',
        'views' => 'المشاهدات',
        'published' => 'منشور',
        'draft' => 'مسودة',
    ],

    'form' => [
        'basic_information' => 'المعلومات الأساسية',
        'location_dls' => 'الموقع (سجل دائرة الأراضي)',
        'location_dls_description' => 'اختر سجل دائرة الأراضي خطوة بخطوة — المحافظة، المنطقة العقارية، القرية، الحوض، الحي — تماماً كأعمدة ملف xlsx. عند الحفظ تُملأ القرية والحي وأكوادها، وتُشتق محافظة الموقع من محافظة دائرة الأراضي. تبقى المديرية فارغة — مناطق دائرة الأراضي نظام مختلف.',
        'media_visibility' => 'الوسائط والظهور',
        'title' => 'العنوان',
        'title_en' => 'العنوان (إنجليزي)',
        'description' => 'الوصف',
        'description_en' => 'الوصف (إنجليزي)',
        'price' => 'السعر',
        'area' => 'المساحة (م²)',
        'type' => 'النوع',
        'dls_governorate' => 'محافظة دائرة الأراضي',
        'cadastral_district' => 'المنطقة العقارية',
        'dls_village' => 'قرية دائرة الأراضي',
        'dls_basin' => 'حوض دائرة الأراضي',
        'neighborhood' => 'الحي',
        'plot_number' => 'رقم القطعة',
        'latitude' => 'خط العرض',
        'longitude' => 'خط الطول',
        'cover_photo' => 'الصورة الرئيسية',
        'photos' => 'الصور',
        'published' => 'منشور',
        'featured' => 'مميز',
        'helper_neighborhood' => 'تتكرر الأسماء داخل الحوض — الرقم بين القوسين يميّز بينها.',
        'helper_plot_number' => 'الإدخال اليدوي الوحيد — أرقام القطع ليست جزءاً من ملف سجل دائرة الأراضي.',
        'helper_coordinates' => 'إحداثيات دقيقة (اختياري) — تُظهر الخريطة في صفحة تفاصيل العقار.',
        'helper_cover' => 'تُستخدم في بطاقات العرض. الافتراضي هو أول صورة من المعرض.',
        'helper_unpublished' => 'العقارات غير المنشورة تبقى مخفية عن واجهة API العامة.',
        'helper_featured' => 'العقارات المميزة تظهر في الصفحة الرئيسية.',
        'error_incomplete_cascade' => 'أكمل سلسلة دائرة الأراضي كاملة، أو اترك كل حقولها فارغة.',
        'error_no_dls_match' => 'لا يوجد سجل مطابق لهذا المزيج في دائرة الأراضي.',
        'fetch_dls_coordinates' => 'جلب الإحداثيات من دائرة الأراضي',
        'fetch_dls_incomplete' => 'أكمل مرجع دائرة الأراضي (القرية، الحوض، رقم القطعة) أولاً.',
        'fetch_dls_bad_plot' => 'رقم القطعة يجب أن يكون رقماً أو بصيغة X/Y.',
        'fetch_dls_no_match' => 'لا توجد قطعة مطابقة لهذا المرجع في دائرة الأراضي.',
        'fetch_dls_unconfigured' => 'خدمة إحداثيات دائرة الأراضي تتطلب بيانات اعتماد غير مهيّأة حالياً. أدخل الإحداثيات يدوياً أو تواصل مع فريق المنصة.',
        'fetch_dls_success' => 'تم جلب الإحداثيات من دائرة الأراضي.',
    ],

    'locale' => [
        'group' => 'تبديل اللغة',
        'switch_en' => 'تبديل اللغة إلى الإنجليزية',
        'switch_ar' => 'تبديل اللغة إلى العربية',
    ],

    'notifications' => [
        'view' => 'عرض',
        'new_message' => 'رسالة جديدة',
        'new_subscriber' => 'مشترك جديد',
        'new_land_offer' => 'عرض أرض جديد',
        'new_property_request' => 'طلب عقار جديد',
    ],

    'pagination' => [
        'previous' => 'السابق',
        'next' => 'التالي',
    ],

    /* Units appended to numeric cells. Kept separate from the column headers
       so a unit can change without touching the label. */
    'units' => [
        'currency' => 'د.أ',
        'area' => 'م²',
    ],

    /* Table column headers. Keys are shared across resources — "Name",
       "Type" and "Governorate" appear in several tables. */
    'columns' => ['active' => 'مفعّل',
        'added' => 'أُضيف',
        'area' => 'المساحة',
        'area_from' => 'المساحة من',
        'area_to' => 'المساحة إلى',
        'area_m2' => 'المساحة (م²)',
        'basin' => 'الحوض',
        'details' => 'التفاصيل',
        'directorate' => 'المديرية',
        'directorates' => 'المديريات',
        'district' => 'المنطقة',
        'email' => 'البريد الإلكتروني',
        'featured' => 'مميّز',
        'governorate' => 'المحافظة',
        'key' => 'المفتاح',
        'listings' => 'العقارات',
        'location' => 'الموقع',
        'mark_as_read' => 'تعليم كمقروء',
        'message' => 'الرسالة',
        'name' => 'الاسم',
        'name_ar' => 'الاسم (عربي)',
        'name_en' => 'الاسم (إنجليزي)',
        'phone' => 'الهاتف',
        'photo' => 'الصورة',
        'plot' => 'القطعة',
        'price' => 'السعر',
        'price_from' => 'السعر من',
        'price_to' => 'السعر إلى',
        'published' => 'منشور',
        'received' => 'تاريخ الاستلام',
        'service' => 'الخدمة',
        'subject' => 'الموضوع',
        'subscribed' => 'تاريخ الاشتراك',
        'title' => 'العنوان',
        'type' => 'النوع',
        'updated' => 'آخر تحديث',
        'value' => 'القيمة',
        'views' => 'المشاهدات',
        'village' => 'القرية',
    ],

];
