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
    | launch. STRIPE_PRICE_MONTHLY / STRIPE_PRICE_YEARLY are the Stripe
    | Price IDs for the app's plans — create the products and prices in
    | the Stripe dashboard first, then paste the IDs here.
    |
    */

    'stripe' => [
        /*
         | The PRD names this app's Stripe env vars UNDO_LEDGER_STRIPE_*; the
         | kit's STRIPE_* names are kept as the fallback so Cashier keeps
         | reading the same keys.
         */
        'key' => env('UNDO_LEDGER_STRIPE_KEY', env('STRIPE_KEY')),
        'secret' => env('UNDO_LEDGER_STRIPE_SECRET', env('STRIPE_SECRET')),
        'webhook_secret' => env('UNDO_LEDGER_STRIPE_WEBHOOK_SECRET', env('STRIPE_WEBHOOK_SECRET')),
        'price_monthly' => env('STRIPE_PRICE_MONTHLY'),
        'price_yearly' => env('STRIPE_PRICE_YEARLY'),
        /*
         * UndoLedger's own Stripe products: the $99/mo Team Pilot price id is
         * the one the billing page checks out. Create the product in Stripe and
         * put its Price ID in STRIPE_PRICE_PILOT.
         */
        'price_pilot' => env('STRIPE_PRICE_PILOT', env('STRIPE_PRICE_MONTHLY')),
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
