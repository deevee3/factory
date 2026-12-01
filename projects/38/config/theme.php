<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding — Hangover Ledger (preproduction branding step)
    |--------------------------------------------------------------------------
    |
    | Branding is a PREPRODUCTION step: it happens before the build. The brand
    | package for this app (PRD section "Preproduction branding: Hangover
    | Ledger") is carried here and overridable per environment:
    |
    |   Ink      #121417   Signal    #E45735
    |   Cool     #2E7D6B   Paper     #F4F1EA
    |   Space Grotesk for headings, IBM Plex Sans for body.
    |
    | Voice/tone: calm, blunt, non-judgmental — a friend who wants you to stop
    | before the next click. The pages read this config, so the identity lives
    | in one place.
    |
    */

    'name' => env('APP_NAME', 'Hangover Ledger'),

    'tagline' => env('APP_TAGLINE', 'Log the loss. See the real cost. Pause before the next click.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#121417'),
        'accent' => env('THEME_ACCENT', '#E45735'),
        'cool' => env('THEME_COOL', '#2E7D6B'),
        'background' => env('THEME_BACKGROUND', '#F4F1EA'),
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#121417'),
        'muted' => env('THEME_MUTED', '#5B6066'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Space Grotesk', system-ui, sans-serif"),
    ],

];
