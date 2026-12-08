<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Official Business WhatsApp Number (E.164 digits without '+')
    |--------------------------------------------------------------------------
    |
    | Must be configured via server environment (OQ-001). Never hardcoded.
    |
    */
    'business_number' => env('WHATSAPP_BUSINESS_NUMBER'),

    /*
    |--------------------------------------------------------------------------
    | Business Display Name
    |--------------------------------------------------------------------------
    */
    'business_name' => env('WHATSAPP_BUSINESS_NAME', env('APP_NAME', 'Dapoer Malika Banyuwangi')),

    /*
    |--------------------------------------------------------------------------
    | Maximum Generated WhatsApp Click-to-Chat URL Length (bytes)
    |--------------------------------------------------------------------------
    |
    | Conservative application-level safety bound (2048 bytes) to keep
    | `https://wa.me/{phone}?text={encoded}` URLs within common browser,
    | proxy, and mobile deep-link limits without silent truncation.
    |
    */
    'max_url_length' => (int) env('WHATSAPP_MAX_URL_LENGTH', 2048),
];
