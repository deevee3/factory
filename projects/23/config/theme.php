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

    'name' => env('APP_NAME', 'CareLoop'),

    'tagline' => env('APP_TAGLINE', 'One family dashboard for what is due, assigned, and missing.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        // CareLoop brand (preproduction branding): Warm Sage, Care Amber,
        // Slate Ink, Paper Cream.
        'primary' => env('THEME_PRIMARY', '#7A8B7A'),
        'accent' => env('THEME_ACCENT', '#D9822B'),
        'background' => env('THEME_BACKGROUND', '#F4F1E8'),
        'surface' => env('THEME_SURFACE', '#EAE4D6'),
        'text' => env('THEME_TEXT', '#24333B'),
        'muted' => env('THEME_MUTED', '#6B7671'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Source Serif 4', Georgia, serif"),
    ],

];
