<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shared database (iMac-hosted Postgres)
    |--------------------------------------------------------------------------
    |
    | The factory backend is ONE shared database hosted on the iMac. Each
    | app connects to it or disconnects from it at will:
    |
    |   SHARED_DB_ENABLED=true  -> connect to the shared database.
    |   SHARED_DB_ENABLED=false -> run disconnected on local SQLite.
    |
    | The kit only connects. It never installs, starts, or manages the
    | database server — that is a separate setup step.
    |
    */

    'shared_db_enabled' => (bool) env('SHARED_DB_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Per-app schema (namespacing)
    |--------------------------------------------------------------------------
    |
    | One unique schema per app inside the shared database. Use the app slug
    | (e.g. "app05", "brain-shield"). All of the app's tables — users,
    | sessions, subscriptions, and the app's own tables — live in this
    | schema, so apps sharing one database never collide. The first
    | migration creates the schema if it does not exist yet.
    |
    */

    'schema' => env('DB_SCHEMA', 'app'),

    /*
    |--------------------------------------------------------------------------
    | App slug
    |--------------------------------------------------------------------------
    |
    | Short slug for this app (matches the factory project folder name).
    | Used for namespacing and logs.
    |
    */

    'slug' => env('APP_SLUG', 'factory-app'),

    /*
    |--------------------------------------------------------------------------
    | Plans (PRD billing section)
    |--------------------------------------------------------------------------
    |
    | What each plan unlocks, shown on the billing page. The Stripe Price IDs
    | come from this app's own Stripe products (see .env); the amounts here are
    | only display text — Stripe is the source of truth for what is charged.
    |
    */

    'plans' => [
        'free' => [
            'name' => 'Free',
            'amount' => '0',
            'interval' => null,
            'stripe_price' => null,
            'unlocks' => ['One audit', 'The sample rule', 'Ask me / Why / Forget', 'Audit report'],
        ],
        'pilot' => [
            'name' => 'Audit Pilot',
            'amount' => '374.50',
            'interval' => 'one-time',
            'stripe_price' => env('STRIPE_PRICE_PILOT'),
            'unlocks' => ['Full audit report', 'Custom rules', 'CSV export'],
        ],
        'team' => [
            'name' => 'Team Audit',
            'amount' => '374.50',
            'interval' => 'monthly',
            'stripe_price' => env('STRIPE_PRICE_TEAM'),
            'unlocks' => ['Multiple audits', 'Custom rules', 'CSV export', 'Full audit history'],
        ],
    ],

];
