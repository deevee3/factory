<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Quiet Den — the brand package from the PRD's Preproduction branding
    | section: Deep Moss #172018 (primary), Warm Cream #F4E8D8 (background),
    | Deal Amber #D97706 (accent), Slate Green #3F5E4F (secondary/muted),
    | Fraunces for headings, IBM Plex Sans for UI text. The mark is a closed
    | door with a leaf-shaped keyhole: private, warm, local.
    |
    | The values below are the defaults; every one can be overridden in .env
    | (APP_NAME, THEME_PRIMARY, THEME_ACCENT, ...). The pages read this
    | config, so the app looks like itself from the first run.
    |
    */

    'name' => env('APP_NAME', 'Quiet Den'),

    'tagline' => env('APP_TAGLINE', 'Small private rooms for trusted people.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#172018'),      // Deep Moss
        'accent' => env('THEME_ACCENT', '#D97706'),        // Deal Amber
        'background' => env('THEME_BACKGROUND', '#F4E8D8'), // Warm Cream
        'surface' => env('THEME_SURFACE', '#FBF5EA'),      // Warm Cream, lit
        'text' => env('THEME_TEXT', '#172018'),            // Deep Moss
        'muted' => env('THEME_MUTED', '#3F5E4F'),          // Slate Green
        'secondary' => env('THEME_SECONDARY', '#3F5E4F'),  // Slate Green
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Fraunces', 'IBM Plex Sans', serif"),
    ],

];
