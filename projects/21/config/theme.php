<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Handmark's brand comes from the PRD's preproduction branding section:
    | a rough hand-stamped seal with an imperfect camel line and ink bleed,
    | Ink #171717, Paper #f4f1ea, Rust #d94f35, Moss #2f5d5a, Fraunces for
    | headings and IBM Plex Mono for labels and body. The voice is tactile,
    | direct and anti-polished — a collector's note, not a tech product.
    |
    | Every value can still be overridden per environment through .env, so
    | the pages read this config and no layout is forked.
    |
    */

    'name' => env('APP_NAME', 'Handmark'),

    'tagline' => env('APP_TAGLINE', 'Proof it was made by a person.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#d94f35'),      // Rust
        'accent' => env('THEME_ACCENT', '#2f5d5a'),        // Moss
        'background' => env('THEME_BACKGROUND', '#f4f1ea'), // Paper
        'surface' => env('THEME_SURFACE', '#ffffff'),
        'text' => env('THEME_TEXT', '#171717'),            // Ink
        'muted' => env('THEME_MUTED', '#5b5750'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Mono', ui-monospace, monospace"),
        'display' => env('THEME_FONT_DISPLAY', "Fraunces, 'IBM Plex Mono', serif"),
    ],

];
