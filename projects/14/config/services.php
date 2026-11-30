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
    | Stripe billing (Laravel Cashier) — per app
    |--------------------------------------------------------------------------
    |
    | One Confident Pick has its own Stripe products, prices and webhook
    | secret: a $5 one-time "single recommendation" and a $15/mo "unlimited
    | monthly" (the PRD's $10–25 band). Use TEST keys (pk_test_ / sk_test_)
    | until launch. Cashier's webhook endpoint is POST /stripe/webhook.
    |
    */

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'price_single' => env('STRIPE_PRICE_SINGLE'),
        'price_unlimited' => env('STRIPE_PRICE_UNLIMITED'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit
    |--------------------------------------------------------------------------
    |
    | Same shared Albert Pass values as config/workos.php, kept here so
    | services that expect them under services.workos keep working.
    |
    */

    'workos' => [
        'client_id' => env('WORKOS_CLIENT_ID'),
        'api_key' => env('WORKOS_API_KEY'),
        'callback_url' => env('WORKOS_CALLBACK_URL'),
    ],

];
