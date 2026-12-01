<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step) — AdLoop
    |--------------------------------------------------------------------------
    |
    | Branding is a PREPRODUCTION step: it happens before the build, not after
    | it. The values below are AdLoop's brand package from the PRD:
    |
    |   Palette: Ember #FF6B35, Charcoal #1F2937, Paper #F6F3EE, Signal #2E8B57
    |   Type:    Space Grotesk (headings), IBM Plex Mono (data tables, exports)
    |   Mark:    a circular arrow with a spark inside (public/images/logo.svg)
    |   Voice:   direct, urgent, operator-to-operator
    |
    | Every value can still be overridden per environment through .env, so the
    | base pages (landing, sign-in, dashboard, settings, billing) render this
    | app's identity without any per-app code branches.
    |
    */

    'name' => env('APP_NAME', 'AdLoop'),

    'tagline' => env('APP_TAGLINE', 'Infinite creative testing for Meta ads that die in 10 days.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#FF6B35'),   // Ember
        'accent' => env('THEME_ACCENT', '#2E8B57'),     // Signal
        'background' => env('THEME_BACKGROUND', '#F6F3EE'), // Paper
        'surface' => env('THEME_SURFACE', '#EDE6DB'),   // Paper tint
        'text' => env('THEME_TEXT', '#1F2937'),         // Charcoal
        'muted' => env('THEME_MUTED', '#6B7280'),
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'Space Grotesk', system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Space Grotesk', system-ui, -apple-system, 'Segoe UI', sans-serif"),
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', ui-monospace, 'SFMono-Regular', monospace"),
    ],

];
