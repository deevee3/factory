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

    'name' => env('APP_NAME', 'WarmSignal'),

    'tagline' => env('APP_TAGLINE', 'One personal detail. Visible, explainable, removable.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    // WarmSignal palette (PRD branding): Warm Amber, Signal Green, Paper Cream,
    // Trust Slate. Env values override these defaults.
    'colors' => [
        'primary' => env('THEME_PRIMARY', '#F2A65A'),   // Warm Amber
        'accent' => env('THEME_ACCENT', '#3E7C64'),     // Signal Green
        'background' => env('THEME_BACKGROUND', '#F6F1E7'), // Paper Cream
        'surface' => env('THEME_SURFACE', '#FDFBF7'),
        'text' => env('THEME_TEXT', '#233138'),         // Trust Slate
        'muted' => env('THEME_MUTED', '#6B7A82'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Bricolage Grotesque', system-ui, sans-serif"),
        // Rule traces are set in the mono face (PRD UI brand rule).
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', ui-monospace, monospace"),
    ],

];
