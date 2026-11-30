<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Action extends Model
{
    protected $table = 'app22_actions';

    protected $fillable = [
        'neighborhood',
        'goal_keyword',
        'action_text',
        'proof_type',
        'nearby_place',
        'is_seed',
        'is_pack',
    ];

    protected function casts(): array
    {
        return [
            'is_seed' => 'boolean',
            'is_pack' => 'boolean',
        ];
    }
}
