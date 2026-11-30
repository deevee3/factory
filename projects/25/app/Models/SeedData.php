<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Sample anchor data shown on the first run, before an org has any real
 * anchors (PRD: home_anchor_seed_data).
 */
class SeedData extends Model
{
    protected $table = 'home_anchor_seed_data';

    protected $fillable = [
        'org_id',
        'anchor_text',
        'next_action',
        'completed',
    ];

    protected function casts(): array
    {
        return [
            'completed' => 'boolean',
        ];
    }
}
