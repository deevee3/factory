<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NextActionSignal extends Model
{
    protected $table = 'careloop_next_action_signals';

    protected $fillable = [
        'signal',
        'score',
    ];

    /**
     * signal => score, read from the rule table.
     */
    public static function scores(): array
    {
        return self::all()->pluck('score', 'signal')->all();
    }
}
