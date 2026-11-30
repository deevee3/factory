<?php

namespace App\Support;

use App\Models\User;

/**
 * Resolve the theme a page renders with.
 *
 * Every page starts from config/theme.php (the Hearthline brand). A paid org's
 * own values from home_anchor_theme_settings are merged on top, which is the
 * PRD rule "paid org pages use the org's theme values from the shared
 * database" and what the Settings save button changes.
 */
class OrgTheme
{
    public static function for(?User $user): array
    {
        $theme = [
            'name' => config('theme.name'),
            'tagline' => config('theme.tagline'),
            'logo' => config('theme.logo'),
            'colors' => config('theme.colors'),
            'fonts' => config('theme.fonts'),
            'branded' => false,
        ];

        $org = $user?->org;

        if (! $org || ! $org->isPaid()) {
            return $theme;
        }

        $settings = $org->themeSettings;

        if (! $settings) {
            return $theme;
        }

        if ($settings->app_name) {
            $theme['name'] = $settings->app_name;
        }

        foreach (['primary', 'accent', 'background', 'text'] as $key) {
            if (! empty($settings->palette_json[$key])) {
                $theme['colors'][$key] = $settings->palette_json[$key];
            }
        }

        if (! empty($settings->typography_json['display'])) {
            $theme['fonts']['display'] = $settings->typography_json['display'].', serif';
        }

        if (! empty($settings->typography_json['ui'])) {
            $theme['fonts']['sans'] = $settings->typography_json['ui'].', sans-serif';
        }

        $theme['branded'] = true;

        return $theme;
    }
}
