<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RuleRun extends Model
{
    protected $table = 'afterthought_rule_runs';

    protected $fillable = [
        'user_id',
        'rule_id',
        'started_at',
        'completed_at',
        'status',
        'suggestions_created',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'suggestions_created' => 'integer',
        ];
    }
}
