<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Dock Decision — the brand package from the PRD's Preproduction branding
    | section: Harbor Slate #1F3A4D (primary), Tide Amber #E8B23C (accent),
    | Foam White #F7F4EF (background), Deep Dock #122431 (text), Rust #B6533D
    | (alert/risk), Space Grotesk for headings and IBM Plex Sans for body text.
    |
    | Voice/tone: plain, practical, dockside — a trusted co-op helper, not a
    | tech dashboard.
    |
    | These are the defaults; every value can be overridden in .env
    | (APP_NAME, THEME_PRIMARY, THEME_ACCENT, ...). The base pages read this
    | config, so the app looks like itself from the first run.
    |
    */

    'name' => env('APP_NAME', 'Dock Decision'),

    'tagline' => env('APP_TAGLINE', 'One clear call before you leave the dock.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#1F3A4D'),      // Harbor Slate
        'accent' => env('THEME_ACCENT', '#E8B23C'),        // Tide Amber
        'background' => env('THEME_BACKGROUND', '#F7F4EF'), // Foam White
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#122431'),            // Deep Dock
        'muted' => env('THEME_MUTED', '#5C6B74'),
        'alert' => env('THEME_ALERT', '#B6533D'),          // Rust
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Space Grotesk', system-ui, sans-serif"),
    ],

];
