<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Plans (PRD Monetization)
    |--------------------------------------------------------------------------
    |
    | Each product is created in this app's own Stripe account:
    |   second-act-full-plan       $99 one-time
    |   second-act-monthly-checkin $29/mo
    | The Price IDs come from .env. Nothing here is a credential.
    |
    */

    'plans' => [
        'free' => [
            'label' => 'Free',
            'price' => 0,
            'stripe_product' => null,
            'stripe_price_key' => null,
            'summary' => 'Assessment, basic path, basic 30-day checklist.',
        ],
        'full_plan' => [
            'label' => 'Full Plan',
            'price' => 99,
            'cadence' => 'one-time',
            'stripe_product' => 'second-act-full-plan',
            'stripe_product_key' => 'product_full_plan',
            'stripe_price_key' => 'price_full_plan',
            'summary' => 'Full plan: income math, scoring detail, and a human review of your first income experiment.',
        ],
        'monthly' => [
            'label' => 'Monthly Check-in',
            'price' => 29,
            'cadence' => 'per month',
            'stripe_product' => 'second-act-monthly-checkin',
            'stripe_product_key' => 'product_monthly_checkin',
            'stripe_price_key' => 'price_monthly_checkin',
            'summary' => 'Monthly check-in, progress tracking, and recurring review requests.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Grace period
    |--------------------------------------------------------------------------
    |
    | Monthly features stay visible for this many days after a failed payment
    | before locking (PRD Billing). A one-time full plan is never affected.
    |
    */

    'grace_days' => (int) env('PLAN_GRACE_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Stripe webhook path (PRD Billing)
    |--------------------------------------------------------------------------
    */

    'webhook_path' => '/webhooks/stripe/second-act',

    /*
    |--------------------------------------------------------------------------
    | WorkOS callback registered under the shared Albert Pass application
    |--------------------------------------------------------------------------
    */

    'callback_path' => '/auth/callback/second-act',

];
