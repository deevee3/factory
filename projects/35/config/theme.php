<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Third Place Commons brand, from projects/35/PRD.md:
    |
    |   Name:   Third Place Commons
    |   Mark:   a rounded porch-bench mark made from three overlapping arcs —
    |           a bench, a path, and a doorway (public/images/logo.svg)
    |   Palette: Porch Amber #F4B350, Brick Red #B23A48, Deep Teal #1F5F66,
    |            Cream #F5EFE6
    |   Type:   Fraunces for headings, IBM Plex Sans for body and UI
    |   Voice:  neighborly, plain, unhurried — a local bulletin board, not a
    |           marketplace pitch
    |
    | These are defaults; .env (APP_NAME, THEME_*) overrides them.
    |
    */

    'name' => env('APP_NAME', 'Third Place Commons'),

    'tagline' => env('APP_TAGLINE', 'Free, recurring places to hang out near you.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#1F5F66'),      // Deep Teal
        'accent' => env('THEME_ACCENT', '#F4B350'),        // Porch Amber
        'brick' => env('THEME_BRICK', '#B23A48'),          // Brick Red
        'background' => env('THEME_BACKGROUND', '#F5EFE6'), // Cream
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#1F5F66'),
        'muted' => env('THEME_MUTED', '#6E7C7E'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Fraunces', Georgia, serif"),
    ],

];
