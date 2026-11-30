<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | Afterthought — the brand package from the PRD's Preproduction branding
    | section: Ink #162028 (text and primary buttons), Paper #F7F4EF (surfaces),
    | Amber #E4B363 (action highlights), Slate #5A6672 (secondary text),
    | Moss #3C6E57 (completed actions). Space Grotesk for headings, IBM Plex Sans
    | for body, IBM Plex Mono for rule scores and timestamps.
    |
    | Voice/tone: calm, direct, operator-minded. The app says "I noticed this"
    | and "here is the next action" — never "ask me anything".
    |
    | The values below are the defaults; every one can be overridden in .env
    | (APP_NAME, THEME_PRIMARY, THEME_ACCENT, ...).
    |
    */

    'name' => env('APP_NAME', 'Afterthought'),

    'tagline' => env('APP_TAGLINE', 'The assistant that notices before you ask.'),

    // Path to the logo file, relative to the public directory. The mark is a
    // circular dial with a quiet dot moving behind a desk line.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#162028'),       // Ink
        'accent' => env('THEME_ACCENT', '#E4B363'),         // Amber
        'background' => env('THEME_BACKGROUND', '#F7F4EF'), // Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),       // Paper-white card surface
        'text' => env('THEME_TEXT', '#162028'),             // Ink
        'muted' => env('THEME_MUTED', '#5A6672'),           // Slate
        'done' => env('THEME_DONE', '#3C6E57'),             // Moss: completed actions
        'alert' => env('THEME_ALERT', '#A6453B'),           // Overdue / ignored states
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'Space Grotesk', system-ui, sans-serif"),
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', monospace"),
    ],

];
