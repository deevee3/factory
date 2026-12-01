<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActionRule extends Model
{
    protected $table = 'undo_ledger_action_rules';

    protected $fillable = [
        'action_type',
        'intent',
        'target',
        'expected_effect',
        'status',
        'reversible',
        'undo_behavior',
    ];

    protected $casts = [
        'reversible' => 'boolean',
    ];
}
