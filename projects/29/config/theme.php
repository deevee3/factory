<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OnlyHere Cincinnati branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | The brand package from the preproduction branding step is carried here:
    | Block Red #C8102E, Brick Brown #7A4F33, Street Slate #334155,
    | Paper White #F8F9FA, Local Green #2E7D32, Archivo Black for headings and
    | IBM Plex Sans for body. Every value can still be overridden per
    | environment with the THEME_* / APP_* variables in .env.
    |
    */

    'name' => env('APP_NAME', 'OnlyHere Cincinnati'),

    'tagline' => env('APP_TAGLINE', 'Places, rituals, and events that only work in Cincinnati.'),

    // Path to the logo file, relative to the public directory: the neighborhood
    // block stamp with a red pin inside a white block.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#C8102E'),     // Block Red
        'accent' => env('THEME_ACCENT', '#2E7D32'),       // Local Green
        'background' => env('THEME_BACKGROUND', '#F8F9FA'), // Paper White
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#334155'),           // Street Slate
        'muted' => env('THEME_MUTED', '#7A4F33'),         // Brick Brown
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Archivo Black', 'IBM Plex Sans', system-ui, sans-serif"),
    ],

];
