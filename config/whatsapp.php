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
];
