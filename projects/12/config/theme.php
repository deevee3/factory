<?php

return [

    /*
    |--------------------------------------------------------------------------
    | App branding (preproduction step)
    |--------------------------------------------------------------------------
    |
    | SpendGate's brand, from the PRD's Preproduction branding section:
    | Ink Navy, Signal Amber, Receipt Paper, Gate Green, Alert Red;
    | IBM Plex Sans for UI text, IBM Plex Mono for amounts, card IDs, and
    | receipts. The voice is a finance controller: precise, calm, audit-ready.
    |
    | Every value can still be overridden per environment with the THEME_*
    | variables in .env, so the brand is carried by config, not by code.
    |
    */

    'name' => env('APP_NAME', 'SpendGate'),

    'tagline' => env('APP_TAGLINE', 'Spend controls for agents: budgets, rules, receipts, flags.'),

    // Path to the logo file, relative to the public directory.
    'logo' => env('APP_LOGO', '/images/logo.svg'),

    'colors' => [
        'primary' => env('THEME_PRIMARY', '#101828'),     // Ink Navy
        'accent' => env('THEME_ACCENT', '#F2A654'),       // Signal Amber
        'background' => env('THEME_BACKGROUND', '#F7F4E8'), // Receipt Paper
        'surface' => env('THEME_SURFACE', '#FFFFFF'),
        'text' => env('THEME_TEXT', '#101828'),           // Ink Navy
        'muted' => env('THEME_MUTED', '#4B5563'),
        'ok' => env('THEME_OK', '#2E7D32'),               // Gate Green
        'alert' => env('THEME_ALERT', '#D64550'),         // Alert Red
    ],

    'fonts' => [
        'sans' => env('THEME_FONT_SANS', "'IBM Plex Sans', system-ui, sans-serif"),
        'display' => env('THEME_FONT_DISPLAY', "'IBM Plex Sans', system-ui, sans-serif"),
        'mono' => env('THEME_FONT_MONO', "'IBM Plex Mono', ui-monospace, monospace"),
    ],

];
