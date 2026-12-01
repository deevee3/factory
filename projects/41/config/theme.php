<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Branding is a PREPRODUCTION step: it happens before the build, not
    | after it. The branding step produces a brand package — app name, logo
    | file, colors, fonts — and this config carries those values. The base
    | pages (landing, sign-in, dashboard, settings, billing) read this
    | config, so each app built from the kit looks like itself without
    | forking the kit.
    |
    | The kit stays brand-neutral until the branding step's values are
    | applied. To brand an app:
    |
    |   1. Set APP_NAME / APP_TAGLINE (or edit the values below).
    |   2. Drop the app's logo file at public/images/logo.svg
    |      (or set APP_LOGO to its path).
    |   3. Set the THEME_* color and font values.
    |
    | Done. No per-app code branches, no copied layouts.
    |
    */

    'name' => env('APP_NAME', 'OwnPath'),

    'tagline' => env('APP_TAGLINE', 'Turn one recurring expense into something you actually own.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    // OwnPath brand palette (preproduction branding): Rust #C34A36,
    // Slate #2F3B45, Paper #F6F4EF, Moss #4F7A5E.
    'colors' => [
        'primary' => env('THEME_PRIMARY', '#C34A36'),
        'accent' => env('THEME_ACCENT', '#4F7A5E'),
        'background' => env('THEME_BACKGROUND', '#F6F4EF'),
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#2F3B45'),
        'muted' => env('THEME_MUTED', '#6B7680'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "Sora, system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "Sora, system-ui, -apple-system, 'Segoe UI', sans-serif"),
        // Numbers and formulas (PRD branding: IBM Plex Mono).
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', ui-monospace, monospace"),
    ],

];
