<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklyReview extends Model
{
    protected $table = 'hangover_weekly_reviews';

    protected $fillable = [
        'user_id',
        'week_start',
        'total_loss',
        'completed_pauses',
        'overdue_limits',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'total_loss' => 'float',
            'completed_pauses' => 'integer',
            'overdue_limits' => 'integer',
        ];
    }
}
