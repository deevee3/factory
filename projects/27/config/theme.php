<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | HoldKeeper — the brand package from the PRD's Preproduction branding
    | section: Deep Slate #17233B (primary), Signal Amber #F2A654 (accent),
    | Paper Cream #F6F2E8 (background), Quiet Green #2E7D62 (success),
    | Inter for UI text, IBM Plex Mono for task IDs, hold timers, and
    | transcript timestamps.
    |
    | The values below are the defaults; every one can be overridden in .env
    | (APP_NAME, THEME_PRIMARY, THEME_ACCENT, ...). The base pages read this
    | config, so the app looks like itself from the first run.
    |
    */

    'name' => env('APP_NAME', 'HoldKeeper'),

    'tagline' => env('APP_TAGLINE', 'A human sits on hold so you don\'t have to.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#17233B'),       // Deep Slate
        'accent' => env('THEME_ACCENT', '#F2A654'),         // Signal Amber
        'background' => env('THEME_BACKGROUND', '#F6F2E8'), // Paper Cream
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#17233B'),             // Deep Slate
        'muted' => env('THEME_MUTED', '#5B6B7A'),
        'success' => env('THEME_SUCCESS', '#2E7D62'),       // Quiet Green
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "Inter, system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "Inter, system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace"),
    ],

];
