<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Org branding values loaded from the shared database (PRD:
 * home_anchor_theme_settings). A paid org's pages use these; a pilot org uses
 * the starter kit theme.
 */
class ThemeSetting extends Model
{
    protected $table = 'home_anchor_theme_settings';

    protected $fillable = [
        'org_id',
        'app_name',
        'logo_direction',
        'palette_json',
        'typography_json',
        'voice_tone',
    ];

    protected function casts(): array
    {
        return [
            'palette_json' => 'array',
            'typography_json' => 'array',
        ];
    }
}
