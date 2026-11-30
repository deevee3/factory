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
    | Stripe billing
    |--------------------------------------------------------------------------
    |
    | Rampwork sells two one-time products, each its own Stripe price:
    |   exit_plan  — $99, unlocks the full exit plan, export, and review
    |   review     — $126 for a one-hour review of the artifact
    | There are no recurring plans, so checkout uses Stripe Checkout in
    | "payment" mode (see App\Services\StripeBilling). Use TEST keys
    | (pk_test_ / sk_test_) until launch.
    |
    */

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'price_exit_plan' => env('STRIPE_PRICE_EXIT_PLAN'),
        'price_review' => env('STRIPE_PRICE_REVIEW'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit
    |--------------------------------------------------------------------------
    |
    | Same values as config/workos.php, kept here so services that expect
    | them under services.workos keep working. All factory apps share the
    | one Albert Pass WorkOS application.
    |
    */

    'workos' => [
        'client_id' => env('WORKOS_CLIENT_ID'),
        'api_key' => env('WORKOS_API_KEY'),
        'redirect_url' => env('WORKOS_REDIRECT_URL'),
    ],

];
