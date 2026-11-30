<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OwnPack defaults (PRD #28 rules and seed data)
    |--------------------------------------------------------------------------
    |
    | These env values are the seed for the ownpack_rules and ownpack_settings
    | tables. The admin settings page writes the live values into the shared
    | database, and the app reads the database first with these as the
    | fallback. Nothing here is a credential, and no URL or host is
    | hard-coded: everything reachable comes from APP_URL and the DB env.
    |
    */

    'starter_pack_price_cents' => (int) env('OWNPACK_STARTER_PACK_PRICE', 9900),

    'pilot_price_cents' => (int) env('OWNPACK_PILOT_PRICE', 4900),

    'cta_label' => env('OWNPACK_CTA_LABEL', 'Get the starter pack'),

    'pilot_cta_label' => env('OWNPACK_PILOT_CTA_LABEL', 'Sign pilot'),

    'trust_label' => env('OWNPACK_TRUST_LABEL', 'Local install. No recurring subscription.'),

    'download_expiry_days' => (int) env('OWNPACK_DOWNLOAD_EXPIRY_DAYS', 365),

    'admin_email' => env('OWNPACK_ADMIN_EMAIL', ''),

    /*
    |--------------------------------------------------------------------------
    | Stripe price IDs for this app's two one-time products
    |--------------------------------------------------------------------------
    */

    'stripe_price_starter_pack' => env('STRIPE_PRICE_STARTER_PACK'),

    'stripe_price_pilot' => env('STRIPE_PRICE_PILOT'),

];
