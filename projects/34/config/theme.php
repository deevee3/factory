<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Clear Plate — the brand package from the PRD's Preproduction branding
    | section: Sage #2E5A44 (primary), Clay #D97757 (accent), Oat #F3E8D8
    | (background), Ink #1F2937 (text), Fraunces for headings, Inter for UI
    | text. Voice is plain, calm, practical, and non-fearful: "watch this",
    | "try this swap" — never "danger" or "diagnosis".
    |
    | Every value below is a default that .env can override (APP_NAME,
    | THEME_PRIMARY, THEME_ACCENT, ...), so the base pages pick up the brand
    | without a per-app code branch.
    |
    */

    'name' => env('APP_NAME', 'Clear Plate'),

    'tagline' => env('APP_TAGLINE', 'One flag, one swap, one step at a time.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#2E5A44'),      // Sage
        'accent' => env('THEME_ACCENT', '#D97757'),        // Clay
        'background' => env('THEME_BACKGROUND', '#F3E8D8'), // Oat
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#1F2937'),            // Ink
        'muted' => env('THEME_MUTED', '#5C6B61'),
        'alert' => env('THEME_ALERT', '#A64A2E'),          // Deep Clay
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'Inter', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Fraunces', 'Inter', serif"),
    ],

    /*
    |--------------------------------------------------------------------------
    | Support
    |--------------------------------------------------------------------------
    |
    | The support email shown on the help page. Set it in .env; nothing else
    | in the app hard-codes a contact or a URL.
    |
    */

    'support_email' => env('SUPPORT_EMAIL', 'hello@clearplate.local'),

];
