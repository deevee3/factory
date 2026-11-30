<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Rampwork — the brand package from the PRD's Preproduction branding
    | section: Concrete #22262A (primary), Signal Orange #FF6B35 (accent),
    | Paper #F4F1EA (background), Slate #556066 (muted), Real Green #2E7D32
    | (success — the "real work" colour), Space Grotesk for headings and IBM
    | Plex Mono for tables and numbers.
    |
    | The values below are the defaults; every one can be overridden in .env
    | (APP_NAME, THEME_PRIMARY, THEME_ACCENT, ...). The pages read this config,
    | so the app looks like Rampwork from the first run.
    |
    */

    'name' => env('APP_NAME', 'Rampwork'),

    'tagline' => env('APP_TAGLINE', 'Get off the fake-work carousel and onto the exit ramp.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#22262A'),      // Concrete
        'accent' => env('THEME_ACCENT', '#FF6B35'),        // Signal Orange
        'background' => env('THEME_BACKGROUND', '#F4F1EA'), // Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#22262A'),            // Concrete
        'muted' => env('THEME_MUTED', '#556066'),          // Slate
        'success' => env('THEME_SUCCESS', '#2E7D32'),      // Real Green
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'Space Grotesk', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Space Grotesk', system-ui, sans-serif"),
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', monospace"),
    ],

];
