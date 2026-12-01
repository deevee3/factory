<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncomeEstimate extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_income_estimates';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected $fillable = ['path_id', 'formula', 'formula_label', 'example_estimate'];

    public function forHours(int $hours): int
    {
        $formula = is_string($this->formula) ? json_decode($this->formula, true) : (array) $this->formula;

        return (int) round(
            (int) ($formula['stipend'] ?? 0)
            + $hours * (int) ($formula['hourly_rate'] ?? 0) * (float) ($formula['factor'] ?? 1)
        );
    }
}
