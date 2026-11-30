<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Stripe billing (Laravel Cashier)
    |--------------------------------------------------------------------------
    |
    | Cashier reads these keys. Quiet Den has its OWN Stripe products and
    | prices: the Host room plan is $9/mo per room. Use TEST keys
    | (pk_test_ / sk_test_) until launch, then paste the app's own Price ID
    | into STRIPE_PRICE_HOST_ROOM.
    |
    */

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'price_host_room' => env('STRIPE_PRICE_HOST_ROOM'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit
    |--------------------------------------------------------------------------
    |
    | Same values as config/workos.php, kept here so services that expect
    | them under services.workos keep working. Every factory app shares the
    | one Albert Pass WorkOS application; only the redirect URL is per app.
    |
    */

    'workos' => [
        'client_id' => env('WORKOS_CLIENT_ID'),
        'api_key' => env('WORKOS_API_KEY'),
        'redirect_url' => env('WORKOS_REDIRECT_URL'),
    ],

];
