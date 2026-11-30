<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Stumble Deck's brand, from the PRD's preproduction branding section:
    | Moss, Amber, Ink, Paper, Plum; Fraunces for headings, IBM Plex Sans
    | for body and UI labels; a stack of five cards with one tilted out.
    |
    | The same values can be overridden per environment with the THEME_*
    | and APP_* variables in .env. The base pages read this config, so the
    | app looks like itself from the first run.
    |
    */

    'name' => env('APP_NAME', 'Stumble Deck'),

    'tagline' => env('APP_TAGLINE', 'Cards you were not looking for.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#2F6B55'),      // Moss
        'accent' => env('THEME_ACCENT', '#F2A654'),        // Amber
        'background' => env('THEME_BACKGROUND', '#F7F4EF'), // Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#22313A'),            // Ink
        'muted' => env('THEME_MUTED', '#7A4E72'),          // Plum
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, -apple-system, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Fraunces', Georgia, serif"),
    ],

];
