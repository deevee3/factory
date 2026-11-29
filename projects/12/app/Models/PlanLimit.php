<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanLimit extends Model
{
    protected $table = 'spendgate_plan_limits';

    protected $fillable = [
        'plan_name',
        'monthly_limit',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'monthly_limit' => 'float',
            'created_at' => 'datetime',
        ];
    }

    public static function monthlyLimitFor(string $plan): float
    {
        $limit = PlanLimit::where('plan_name', $plan)->first();

        return $limit ? (float) $limit->monthly_limit : 0.0;
    }
}
