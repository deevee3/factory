<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (Tether — preproduction branding step)
    |--------------------------------------------------------------------------
    |
    | From projects/40/PRD.md, "Preproduction branding: Tether":
    |   Warm Amber #F4A261, Deep Slate #22313A, Sage #7A9E8E, Cream #F7F4EF,
    |   Fraunces for headings, Inter for body and UI. Buttons use Warm Amber
    |   on Deep Slate; summaries sit on Cream with Sage accents.
    |
    | The starter kit layouts read these keys, so the app is branded without
    | forking the kit. The values can be overridden per environment through
    | the THEME_* variables in .env.
    |
    */

    'name' => env('APP_NAME', 'Tether'),

    'tagline' => env('APP_TAGLINE', 'Daily check-ins that catch the tension before it becomes a fight.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#F4A261'),     // Warm Amber
        'accent' => env('THEME_ACCENT', '#7A9E8E'),       // Sage
        'background' => env('THEME_BACKGROUND', '#F7F4EF'), // Cream
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#22313A'),           // Deep Slate
        'muted' => env('THEME_MUTED', '#6B7A82'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "Inter, system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "Fraunces, Georgia, serif"),
    ],

];
