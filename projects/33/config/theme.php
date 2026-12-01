<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | ToolRank's brand package from the preproduction branding step:
    |
    |   Name      ToolRank
    |   Mark      A bracket glyph with one amber rank dot inside (public/images/logo.svg)
    |   Palette   Graphite #14181C, Signal Amber #F2A65A, Paper #F7F4EF, Rule #2E3438
    |   Type      Space Grotesk (headings), IBM Plex Mono (numbers and fields)
    |   Voice     Direct, practical, no fluff — speaks like a freelancer pricing a job.
    |
    | Every value below is env-overridable (THEME_* in .env), so the pages
    | read the brand from one place. The landing, sign-in, dashboard,
    | calculator, registry, template, review, and billing pages all use it.
    |
    */

    'name' => env('APP_NAME', 'ToolRank'),

    'tagline' => env('APP_TAGLINE', 'Free tools that price the job, then sell the template.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#14181C'),     // Graphite
        'accent' => env('THEME_ACCENT', '#F2A65A'),       // Signal Amber
        'background' => env('THEME_BACKGROUND', '#F7F4EF'), // Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#14181C'),
        'muted' => env('THEME_MUTED', '#5C666D'),
        'border' => env('THEME_BORDER', '#2E3438'),       // Rule
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'Space Grotesk', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Space Grotesk', system-ui, sans-serif"),
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', monospace"),
    ],

];
