<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Still Here — the brand package from the PRD's "Preproduction branding"
    | section: Ink #14232C (headings, body text, focus timer), Ember #E45735
    | (distraction buttons, pack CTA, alerts), Paper #F6F1E8 (page background,
    | calm surfaces), Moss #2E6F57 (progress bar, success states, pack badges).
    | Source Serif 4 for headings and reflections, IBM Plex Sans for UI labels,
    | buttons and tables. Voice: calm, direct, non-shaming — "notice, log,
    | continue".
    |
    | The values below are the defaults; every one can be overridden in .env
    | (APP_NAME, THEME_PRIMARY, THEME_ACCENT, ...). The pages read this config,
    | so the app looks like itself from the first run.
    |
    */

    'name' => env('APP_NAME', 'Still Here'),

    'tagline' => env('APP_TAGLINE', 'Notice, log, continue.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#14232C'),      // Ink
        'accent' => env('THEME_ACCENT', '#2E6F57'),        // Moss
        'background' => env('THEME_BACKGROUND', '#F6F1E8'), // Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#14232C'),            // Ink
        'muted' => env('THEME_MUTED', '#5A6A72'),
        'ember' => env('THEME_EMBER', '#E45735'),          // Ember
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Source Serif 4', 'Georgia', serif"),
    ],

];
