<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'app32_rules';

    protected $fillable = [
        'trigger_type',
        'rule_text',
        'severity',
        'active',
        'keywords',
        'missing_signals',
        'fix',
        'why_it_matters',
        'estimated_impact',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'severity' => 'integer',
            'keywords' => 'array',
            'missing_signals' => 'array',
        ];
    }

    /**
     * The active rule for a trigger type, or null when the rule is switched off
     * (or does not exist) — the check records that rather than guessing.
     */
    public static function activeFor(string $triggerType): ?Rule
    {
        return self::where('trigger_type', $triggerType)->where('active', true)->first();
    }
}
