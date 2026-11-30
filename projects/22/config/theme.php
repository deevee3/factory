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
    | Handmade Cincinnati brand (preproduction branding step)
    |--------------------------------------------------------------------------
    |
    | Palette: Rust #A8442D, Paper #F4F1E8, Ink #1F2426, Moss #4C7A5C.
    | Type: serif headings (Georgia / Playfair Display), body in
    | Inter or IBM Plex Sans. Voice: plain, local, unhurried — the app
    | talks like a neighborhood sign, not a feed.
    |
    */

    'name' => env('APP_NAME', 'Handmade Cincinnati'),

    'tagline' => env('APP_TAGLINE', 'One physical action in Cincinnati, today.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#A8442D'),
        'accent' => env('THEME_ACCENT', '#4C7A5C'),
        'background' => env('THEME_BACKGROUND', '#F4F1E8'),
        'surface' => env('THEME_SURFACE', '#FBF9F3'),
        'text' => env('THEME_TEXT', '#1F2426'),
        'muted' => env('THEME_MUTED', '#6C6B64'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "Inter, 'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "Georgia, 'Playfair Display', serif"),
    ],

];
