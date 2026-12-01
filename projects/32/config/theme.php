<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | SignalTeardown — the brand package from the PRD's Preproduction branding
    | section: Signal Red #E63946 (primary), Midnight #111827 (text/background),
    | Paper #F4F1EA (background), Lime #7C9A66 (accent), Space Grotesk for
    | headings, IBM Plex Mono for data and the outreach message body.
    |
    | These are the defaults; every one can be overridden in .env
    | (APP_NAME, THEME_PRIMARY, THEME_ACCENT, ...). The base pages read this
    | config, so the app looks like itself from the first run.
    |
    */

    'name' => env('APP_NAME', 'SignalTeardown'),

    'tagline' => env('APP_TAGLINE', 'One trigger, one teardown, sent before the SDR wakes up.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#E63946'),      // Signal Red
        'accent' => env('THEME_ACCENT', '#7C9A66'),        // Lime
        'background' => env('THEME_BACKGROUND', '#F4F1EA'), // Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#111827'),            // Midnight
        'muted' => env('THEME_MUTED', '#6B7280'),
        'alert' => env('THEME_ALERT', '#E63946'),          // Signal Red
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'Space Grotesk', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Space Grotesk', system-ui, sans-serif"),
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', monospace"),
    ],

];
