<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentHistory extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_assessment_history';

    protected $fillable = ['user_id', 'assessment_id', 'opened_at'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'opened_at' => 'datetime',
        ];
    }
}
