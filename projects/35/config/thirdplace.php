<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Plans (PRD: Billing / Monetization)
    |--------------------------------------------------------------------------
    |
    | Third Place Commons sells one plan. "Free" is not a Stripe product: a
    | signed-in member with no venue subscription is simply a free user.
    |
    */

    'plans' => [
        'featured' => [
            'label' => 'Venue Featured',
            'stripe_product_slug' => 'third-place-commons-featured',
            'product' => env('STRIPE_PRODUCT_FEATURED', 'prod_your_third_place_commons_featured_product_id'),
            'price' => env('STRIPE_PRICE_FEATURED_MONTHLY', 'price_your_third_place_commons_featured_price_id'),
            'price_cents' => 2500,
            'interval' => 'month',
            'unlocks' => "Featured badge, weekly what's-on line, venue dashboard, billing portal",
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Billing grace period (PRD: a past_due venue keeps featured for 7 days)
    |--------------------------------------------------------------------------
    */

    'grace_days' => (int) env('BILLING_GRACE_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Neighborhood the listings default to
    |--------------------------------------------------------------------------
    */

    'neighborhood' => env('DEFAULT_NEIGHBORHOOD', 'Over-the-Rhine, Cincinnati'),

    /*
    |--------------------------------------------------------------------------
    | Validation vocabularies (PRD: Validation rules)
    |--------------------------------------------------------------------------
    */

    'place_types' => ['Run club', 'Sauna', 'Neighborhood club', 'Library meetup', 'Maker space'],

    'recurring_values' => ['Weekly', 'None'],

    // Cost is one of: Free, Under $10, $10, or a numeric dollar amount.
    'cost_pattern' => '/^(free|under \$\d+|\$?\d+(\.\d{1,2})?)$/i',

    // Time is a weekday plus a time, e.g. "Tue 6:30 pm".
    'time_pattern' => '/^(Mon|Tue|Wed|Thu|Fri|Sat|Sun)\s+\d{1,2}:\d{2}\s?(am|pm)$/i',

    /*
    |--------------------------------------------------------------------------
    | Filter keyword map (PRD: Explicit rules) — seeded into tpf_place_rules.
    |--------------------------------------------------------------------------
    */

    'filter_rules' => [
        ['keyword' => 'Free', 'filter_type' => 'cost', 'filter_value' => 'Free'],
        ['keyword' => 'Nearby', 'filter_type' => 'distance_miles', 'filter_value' => '<= 2.0'],
        ['keyword' => 'Recurring', 'filter_type' => 'recurring', 'filter_value' => 'Weekly'],
        ['keyword' => 'Quiet', 'filter_type' => 'type', 'filter_value' => 'Library meetup, Neighborhood club, Sauna'],
        ['keyword' => 'Active', 'filter_type' => 'type', 'filter_value' => 'Run club, Maker space'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Day-one seed listings (PRD: Seed data)
    |--------------------------------------------------------------------------
    */

    'seed_places' => [
        ['name' => 'Cincinnati Run Club', 'type' => 'Run club', 'cost' => 'Free', 'time' => 'Tue 6:30 pm', 'distance_miles' => 1.2, 'recurring' => 'Weekly', 'description' => 'Easy-pace loop out of Over-the-Rhine, then coffee afterwards. No pace groups, no fees.'],
        ['name' => 'Cincinnati Sauna Club', 'type' => 'Sauna', 'cost' => '$10', 'time' => 'Wed 8:00 pm', 'distance_miles' => 2.0, 'recurring' => 'Weekly', 'description' => 'One hour in the infrared sauna, then a plain talk in the back room.'],
        ['name' => 'Over-the-Rhine Neighborhood Club', 'type' => 'Neighborhood club', 'cost' => 'Free', 'time' => 'Sat 10:00 am', 'distance_miles' => 0.8, 'recurring' => 'Weekly', 'description' => 'Front-porch meet-up on Walnut Street. Bring a chair, bring a neighbour.'],
        ['name' => 'Cincinnati Public Library Downtown', 'type' => 'Library meetup', 'cost' => 'Free', 'time' => 'Thu 7:00 pm', 'distance_miles' => 1.5, 'recurring' => 'Weekly', 'description' => 'Quiet reading-room night. No cost, no signup, no noise.'],
        ['name' => 'Cincinnati Maker Space Open Night', 'type' => 'Maker space', 'cost' => 'Under $10', 'time' => 'Fri 6:00 pm', 'distance_miles' => 3.0, 'recurring' => 'Weekly', 'description' => 'Open benches and tools. Materials cost a few dollars; sitting in is free.'],
    ],

    // The first named venue (PRD: one venue host record, no active subscription).
    'seed_venue' => [
        'name' => 'Cincinnati Run Club',
        'email' => 'hello@cincinnati-run-club.example',
    ],

    // Roles a user can hold (PRD: Auth / Role rule).
    'roles' => ['member', 'venue_host', 'admin'],

    // RSVP statuses (PRD: Validation rules).
    'rsvp_statuses' => ['joined', 'cancelled'],

    // Subscription statuses (PRD: Validation rules).
    'subscription_statuses' => ['active', 'past_due', 'canceled'],
];
