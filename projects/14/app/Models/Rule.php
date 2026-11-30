<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'recommender_rules';

    public $timestamps = false;

    protected $fillable = [
        'priority',
        'match_field',
        'fallback_order',
    ];

    /**
     * The fields matching uses, in rule priority order.
     */
    public static function matchFields(): array
    {
        return self::orderBy('priority')
            ->get()
            ->pluck('match_field')
            ->all();
    }

    /**
     * Which field to give up first when nothing matches exactly: the highest
     * fallback_order first (dietary need, then vibe, then budget band),
     * leaving city and occasion standing.
     */
    public static function relaxationOrder(): array
    {
        return self::where('fallback_order', '>', 0)
            ->orderBy('fallback_order', 'desc')
            ->get()
            ->pluck('match_field')
            ->all();
    }
}
