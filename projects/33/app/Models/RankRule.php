<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RankRule extends Model
{
    protected $table = 'toolrank_rank_rules';

    public $timestamps = false;

    protected $fillable = [
        'rule_name',
        'formula',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The active ranking formula. The registry page prints it so the ranking
     * shown on screen is the rule stored in the database, not a hard-coded
     * string in the view.
     */
    public static function activeFormula(): string
    {
        $rule = self::where('active', true)->first();

        return $rule ? $rule->formula : 'total_score = intent_score + conversion_score + ease_score';
    }
}
