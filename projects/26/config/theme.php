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

    /*
    |--------------------------------------------------------------------------
    | PlainPage brand (PRD "Preproduction branding")
    |--------------------------------------------------------------------------
    |
    | Paper #f6f4ef, Ink #111111, Alert red #c94f4f, Graphite #444444.
    | IBM Plex Mono for headings and labels, Georgia for body text.
    | Voice: direct, human, unpolished — the app says what the offer is
    | without hype.
    |
    */
    'name' => env('APP_NAME', 'PlainPage'),

    'tagline' => env('APP_TAGLINE', 'Plain pages for makers who hate marketing.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#111111'),
        'accent' => env('THEME_ACCENT', '#c94f4f'),
        'background' => env('THEME_BACKGROUND', '#f6f4ef'),
        'surface' => env('THEME_SURFACE', '#ffffff'),
        'text' => env('THEME_TEXT', '#111111'),
        'muted' => env('THEME_MUTED', '#444444'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "Georgia, 'Times New Roman', serif"),
        'display' => env('THEME_FONT_DISPLAY', "'IBM Plex Mono', 'Courier New', monospace"),
    ],

];
