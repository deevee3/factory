<?php

/*
|--------------------------------------------------------------------------
| Theme — Second Act Engine
|--------------------------------------------------------------------------
|
| The PRD's preproduction branding: Ember Amber #E5632B, Slate Indigo #2F3E46,
| Warm Paper #F4F1EA, Moss Green #4C7A58, Ink #172026. Fraunces for headings,
| IBM Plex Sans for body and UI. Warm paper background, amber accents, dark
| slate text, moss green progress states — not generic modern blue.
|
*/

return [
    'name' => env('APP_NAME', 'Second Act Engine'),
    'tagline' => env('APP_TAGLINE', 'Design the second act: income, purpose, and contribution after 65.'),
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#E5632B'),      // Ember Amber
        'accent' => env('THEME_ACCENT', '#4C7A58'),        // Moss Green
        'background' => env('THEME_BACKGROUND', '#F4F1EA'), // Warm Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#172026'),            // Ink
        'muted' => env('THEME_MUTED', '#2F3E46'),          // Slate Indigo
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Fraunces', Georgia, 'Times New Roman', serif"),
    ],
];
