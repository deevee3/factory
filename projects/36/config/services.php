<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe billing (per-app products, Laravel Cashier + Stripe Checkout)
    |--------------------------------------------------------------------------
    |
    | Second Act Engine has its own Stripe products:
    |   second-act-full-plan       $99 one-time
    |   second-act-monthly-checkin $29/mo
    | Paste the Price IDs from Stripe into .env. The webhook endpoint is
    | APP_URL/webhooks/stripe/second-act.
    |
    */

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'price_full_plan' => env('STRIPE_PRICE_FULL_PLAN'),
        'price_monthly_checkin' => env('STRIPE_PRICE_MONTHLY_CHECKIN'),
        'product_full_plan' => env('STRIPE_PRODUCT_FULL_PLAN'),
        'product_monthly_checkin' => env('STRIPE_PRODUCT_MONTHLY_CHECKIN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit — the shared Albert Pass application
    |--------------------------------------------------------------------------
    |
    | One WorkOS application for every factory app. This app registers only
    | its own callback URL (/auth/callback/second-act) under Albert Pass.
    |
    */

    'workos' => [
        'client_id' => env('WORKOS_CLIENT_ID'),
        'api_key' => env('WORKOS_API_KEY'),
        'redirect_url' => env('WORKOS_CALLBACK_URL'),
    ],

];
