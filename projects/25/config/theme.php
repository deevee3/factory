<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Hearthline — the brand package from the PRD's Preproduction branding
    | section: Warm Brick #B35A34 (primary), Slate #2E3A44 (text), Ochre
    | #E4B363 (accent), Cream #F4F1E8 (background). Fraunces for headings,
    | Inter for UI and body text. Voice: plain, practical, non-judgmental —
    | it speaks like a caseworker helping someone make one small stable move.
    |
    | These are the defaults; every one can be overridden in .env (APP_NAME,
    | THEME_PRIMARY, THEME_ACCENT, ...). A paid org's own theme values are
    | loaded from home_anchor_theme_settings and merged over these (see
    | App\Support\OrgTheme), so the app looks like itself from the first run
    | and like the org once the license is paid.
    |
    */

    'name' => env('APP_NAME', 'Hearthline'),

    'tagline' => env('APP_TAGLINE', 'One small anchor that makes a life feel settled.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#B35A34'),      // Warm Brick
        'accent' => env('THEME_ACCENT', '#E4B363'),        // Ochre
        'background' => env('THEME_BACKGROUND', '#F4F1E8'), // Cream
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#2E3A44'),            // Slate
        'muted' => env('THEME_MUTED', '#6C7681'),          // Slate, softened
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'Inter', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Fraunces', 'Inter', Georgia, serif"),
    ],

    /*
    |--------------------------------------------------------------------------
    | Voice / tone (PRD brand rule)
    |--------------------------------------------------------------------------
    |
    | Kept in config so copy on every page is written in the same register:
    | plain, practical, non-judgmental.
    */
    'voice' => env('THEME_VOICE', 'plain, practical, non-judgmental'),

];
