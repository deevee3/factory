<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | One Confident Pick — the brand package from the PRD's Preproduction
    | branding section: Ink #12100e, Warm Amber #f4b942, Sage #7f8c8b,
    | Paper #f7f4ef; Fraunces for headings, Inter for UI. Voice: direct,
    | confident, human — "one pick, no noise".
    |
    | Every value can still be overridden per environment with the THEME_*
    | variables in .env.example, so the pages keep reading the config.
    |
    */

    'name' => env('APP_NAME', 'One Confident Pick'),

    'tagline' => env('APP_TAGLINE', 'One pick, no noise. A human curator answers your ask in 24 hours.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#12100e'),   // Ink
        'accent' => env('THEME_ACCENT', '#f4b942'),     // Warm Amber
        'background' => env('THEME_BACKGROUND', '#f7f4ef'), // Paper
        'surface' => env('THEME_SURFACE', '#fdfbf7'),
        'text' => env('THEME_TEXT', '#12100e'),         // Ink
        'muted' => env('THEME_MUTED', '#7f8c8b'),       // Sage
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "Inter, system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "Fraunces, Georgia, 'Times New Roman', serif"),
    ],

];
