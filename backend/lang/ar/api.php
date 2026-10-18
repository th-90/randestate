<?php

/*
|--------------------------------------------------------------------------
| Public API strings — العربية
|--------------------------------------------------------------------------
|
| Every user-facing string the public API returns. Values must stay
| byte-identical to what the feature tests assert; the English mirror
| lives in lang/en/api.php.
|
*/

return [

    // Error envelopes rendered by the exception handler (bootstrap/app.php).
    'not_found' => 'غير موجود.',
    'rate_limited' => 'طلبات كثيرة جداً. حاول مرة أخرى لاحقاً.',
    'server_error' => 'خطأ في الخادم.',

    // Lead form success messages (App\Http\Controllers\Api\LeadController).
    'contact_received' => 'تم استلام رسالتك.',
    'newsletter_subscribed' => 'تم الاشتراك بنجاح.',
    'entrustment_received' => 'تم استلام عرضك.',
    'property_request_received' => 'تم استلام طلبك.',

    // Cross-field validation (StorePropertyRequestRequest::validateRange()).
    // %s placeholders receive the displayable attribute names, largest first.
    'range_inverted' => 'يجب أن تكون قيمة %s أكبر من أو تساوي قيمة %s.',

    // Cross-field validation (App\Support\DlsCascade).
    'dls_mismatch' => 'الموقع المختار لا يتبع المحافظة والمنطقة المحددتين.',
    'dls_incomplete' => 'يجب اختيار الموقع الأعلى أولاً.',

];
