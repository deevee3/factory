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
     * UndoLedger brand (preproduction branding step): Ledger Ink #142133,
     * Caution Amber #F2A654, Reversal Slate #3E5C76, Paper White #F6F7F9,
     * Inter for UI and IBM Plex Mono for action IDs and audit timestamps.
     */
    'name' => env('APP_NAME', 'UndoLedger'),

    'tagline' => env('APP_TAGLINE', 'Let agents act. Keep the undo button in your hand.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#142133'),   // Ledger Ink
        'accent' => env('THEME_ACCENT', '#F2A654'),     // Caution Amber
        'background' => env('THEME_BACKGROUND', '#F6F7F9'), // Paper White
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#142133'),         // Ledger Ink
        'muted' => env('THEME_MUTED', '#3E5C76'),       // Reversal Slate
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "Inter, system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "Inter, system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', 'SFMono-Regular', monospace"),
    ],

];
