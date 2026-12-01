<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'hangover_rules';

    protected $fillable = [
        'rule_type',
        'input_name',
        'rule_value',
    ];

    /**
     * The stored rule value for a type/input pair, or null when the rule is
     * missing (the caller then uses its own fallback).
     */
    public static function value(string $ruleType, string $inputName): ?string
    {
        $value = static::where('rule_type', $ruleType)
            ->where('input_name', $inputName)
            ->value('rule_value');

        return $value === null ? null : (string) $value;
    }
}
