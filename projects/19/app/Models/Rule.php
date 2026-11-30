<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'hookline_rules';

    protected $fillable = [
        'rule_type',
        'keyword',
        'deliverable_type',
        'liability_statement',
        'incident_behavior',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public static function deliverableTypeRules()
    {
        return self::where('rule_type', 'deliverable_type')
            ->where('active', true)
            ->orderBy('id')
            ->get();
    }

    public static function liabilityRules()
    {
        return self::where('rule_type', 'liability')
            ->where('active', true)
            ->orderBy('id')
            ->get();
    }
}
