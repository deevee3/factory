<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyCheckin extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_monthly_checkins';

    protected $fillable = ['user_id', 'assessment_id', 'month', 'progress_summary', 'next_action', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }
}
