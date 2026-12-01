<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe billing (Laravel Cashier)
    |--------------------------------------------------------------------------
    |
    | Cashier reads these keys. Use TEST keys (pk_test_ / sk_test_) until
    | launch. Clear Plate has its own Stripe product: "Food and Toxin
    | Awakening Pilot" at $9/mo — create the product and price in the Stripe
    | dashboard first, then paste the Price ID into STRIPE_PRICE_PILOT.
    |
    */

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        // Per-app product: Clear Plate's $9/mo Pilot plan.
        'price_pilot' => env('STRIPE_PRICE_PILOT'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit
    |--------------------------------------------------------------------------
    |
    | Same values as config/workos.php, kept here so services that expect
    | them under services.workos keep working.
    |
    */

    'workos' => [
        'client_id' => env('WORKOS_CLIENT_ID'),
        'api_key' => env('WORKOS_API_KEY'),
        'redirect_url' => env('WORKOS_REDIRECT_URL'),
    ],

];
