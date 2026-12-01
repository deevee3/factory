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

    /*
    |--------------------------------------------------------------------------
    | SignalTeardown billing plans
    |--------------------------------------------------------------------------
    |
    | Free has no Stripe subscription. Pilot ($49/mo per seat) is this app's own
    | Stripe product; its Price ID lives in STRIPE_PRICE_PILOT.
    |
    */
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'price_pilot' => env('STRIPE_PRICE_PILOT'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit
    |--------------------------------------------------------------------------
    |
    | WorkOS settings live in config/workos.php. Nothing else belongs here.
    |
    */

];
