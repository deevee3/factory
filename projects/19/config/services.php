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
    | Stripe billing (Laravel Cashier) — per-app products and prices
    |--------------------------------------------------------------------------
    |
    | Cashier reads these keys. Hookline Review has its own Stripe products:
    | Standard $150 per deliverable review, Premium $500 per deliverable
    | review. Use TEST keys (pk_test_ / sk_test_) until launch. The Price IDs
    | come from STRIPE_PRICE_STANDARD / STRIPE_PRICE_PREMIUM.
    |
    */

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'product_standard' => env('STRIPE_PRODUCT_STANDARD'),
        'product_premium' => env('STRIPE_PRODUCT_PREMIUM'),
        'price_standard' => env('STRIPE_PRICE_STANDARD'),
        'price_premium' => env('STRIPE_PRICE_PREMIUM'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit
    |--------------------------------------------------------------------------
    |
    | Shared Albert Pass application (one WorkOS app for every factory app);
    | this app registers only its own callback URL under it.
    |
    */

    'workos' => [
        'client_id' => env('WORKOS_CLIENT_ID'),
        'api_key' => env('WORKOS_API_KEY'),
        'redirect_url' => env('WORKOS_CALLBACK_URL', env('WORKOS_REDIRECT_URL', env('APP_URL').'/authenticate')),
    ],

];
