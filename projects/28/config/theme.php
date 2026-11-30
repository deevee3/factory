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
    | OwnPack brand (preproduction branding, PRD #28)
    |--------------------------------------------------------------------------
    |
    | Ink #121418, Amber #F2B705, Slate #2F4858, Paper #F7F4EF.
    | Space Grotesk for headings, IBM Plex Mono for UI labels and license keys.
    | Voice: direct, plain, ownership-first — it talks like a tool you bought,
    | not a service you rent.
    |
    */

    'name' => env('APP_NAME', 'OwnPack'),

    'tagline' => env('APP_TAGLINE', 'Software you actually own. Pay once, run it on your machine.'),

    // Path to the logo file, relative to the public directory.
    // OwnPack mark: a square keyhole in a solid box, with a download arrow
    // cut into the key (public/images/logo.svg).
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#2F4858'),   // Slate
        'accent' => env('THEME_ACCENT', '#F2B705'),     // Amber
        'background' => env('THEME_BACKGROUND', '#F7F4EF'), // Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#121418'),         // Ink
        'muted' => env('THEME_MUTED', '#2F4858'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Space Grotesk', system-ui, sans-serif"),
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', 'SFMono-Regular', monospace"),
    ],

];
