<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The pilot couple's day-one sample data (PRD "Rules and seed data").
 */
class SeedCheckIn extends Model
{
    protected $table = 'tether_seed_check_ins';

    // created_at has a database default; there is no updated_at column.
    public $timestamps = false;

    protected $fillable = [
        'couple_id',
        'day',
        'partner_a_mood',
        'partner_a_stress',
        'partner_a_concern',
        'partner_a_need',
        'partner_b_mood',
        'partner_b_stress',
        'partner_b_concern',
        'partner_b_need',
        'conflict_text',
    ];

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'partner_a_mood' => 'integer',
            'partner_a_stress' => 'integer',
            'partner_b_mood' => 'integer',
            'partner_b_stress' => 'integer',
        ];
    }
}
