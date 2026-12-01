<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $table = 'ft_plans';

    protected $fillable = ['user_id', 'week_start', 'reminder_day'];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
        ];
    }

    public function steps()
    {
        return $this->hasMany(PlanStep::class, 'plan_id');
    }
}
