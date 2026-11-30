<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Hookline Review — the brand package from the PRD's Preproduction branding
    | section: Ink #162332 (primary), Signal #E45735 (accent/alert), Paper
    | #F6F7F9 (background), Seal #2F7D6E (the accountability seal), Space Grotesk
    | for headings, IBM Plex Sans for body. Voice: plain, accountable, direct —
    | the app says "A named person reviewed this" and avoids hype.
    |
    | These are the defaults; every one can be overridden in .env
    | (APP_NAME, THEME_PRIMARY, THEME_ACCENT, ...). The pages read this config,
    | so the app looks like itself from the first run.
    |
    */

    'name' => env('APP_NAME', 'Hookline Review'),

    'tagline' => env('APP_TAGLINE', 'A named person reviewed this.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#162332'),        // Ink
        'accent' => env('THEME_ACCENT', '#E45735'),          // Signal
        'background' => env('THEME_BACKGROUND', '#F6F7F9'),  // Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#162332'),              // Ink
        'muted' => env('THEME_MUTED', '#5A6572'),
        'alert' => env('THEME_ALERT', '#E45735'),            // Signal
        'seal' => env('THEME_SEAL', '#2F7D6E'),              // Seal
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Space Grotesk', system-ui, sans-serif"),
    ],

    /*
    |--------------------------------------------------------------------------
    | Plans (PRD Billing table)
    |--------------------------------------------------------------------------
    |
    | Free costs nothing. Standard and Premium are charged per deliverable
    | review through this app's own Stripe products.
    */
    'plans' => [
        'standard' => ['label' => 'Standard review', 'amount' => 15000],
        'premium' => ['label' => 'Premium review', 'amount' => 50000],
    ],

];
