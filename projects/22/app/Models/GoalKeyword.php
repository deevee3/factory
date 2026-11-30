<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoalKeyword extends Model
{
    protected $table = 'app22_goal_keywords';

    protected $fillable = ['keyword', 'action_ids'];

    protected function casts(): array
    {
        return [
            'action_ids' => 'array',
        ];
    }
}
