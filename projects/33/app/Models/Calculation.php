<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Calculation extends Model
{
    protected $table = 'toolrank_calculations';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'project_value',
        'expenses',
        'target_profit',
        'estimated_hours',
        'hourly_rate',
        'valid',
    ];

    protected function casts(): array
    {
        return [
            'project_value' => 'float',
            'expenses' => 'float',
            'target_profit' => 'float',
            'estimated_hours' => 'float',
            'hourly_rate' => 'float',
            'valid' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The PRD calculation rule:
     *   hourly rate = (project value - expenses - target profit) / estimated hours
     * Hours must be > 0 or the result is invalid.
     */
    public static function hourlyRate(float $projectValue, float $expenses, float $targetProfit, float $hours): ?float
    {
        if ($hours <= 0) {
            return null;
        }

        return round(($projectValue - $expenses - $targetProfit) / $hours, 2);
    }
}
