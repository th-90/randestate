<?php

/*
|--------------------------------------------------------------------------
| Public API strings — English
|--------------------------------------------------------------------------
|
| English mirror of lang/ar/api.php. The exception handler, the lead
| controller, and the property-request range check all read from here
| when the client asks for `en`.
|
*/

return [

    // Error envelopes rendered by the exception handler (bootstrap/app.php).
    'not_found' => 'Not found.',
    'rate_limited' => 'Too many requests. Please try again later.',
    'server_error' => 'Server error.',

    // Lead form success messages (App\Http\Controllers\Api\LeadController).
    'contact_received' => 'Your message has been received.',
    'newsletter_subscribed' => 'Subscribed successfully.',
    'entrustment_received' => 'Your offer has been received.',
    'property_request_received' => 'Your request has been received.',

    // Cross-field validation (StorePropertyRequestRequest::validateRange()).
    // %s placeholders receive the displayable attribute names, largest first.
    'range_inverted' => 'The %s must be greater than or equal to the %s.',

    // Cross-field validation (App\Support\DlsCascade).
    'dls_mismatch' => 'The selected location does not belong to the chosen governorate and district.',
    'dls_incomplete' => 'Choose the parent location first.',

];
