<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'spendgate_rules';

    protected $fillable = [
        'team_id',
        'condition_type',
        'condition_value',
        'score',
        'action',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    /**
     * The public rule set shown on the Sample rules page.
     */
    public static function publicDefaults()
    {
        return Rule::whereNull('team_id')->orderBy('id')->get();
    }
}
