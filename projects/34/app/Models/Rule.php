<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'ft_rules';

    protected $fillable = ['flag_name', 'score_value', 'description'];

    public function scoreValue(): int
    {
        return (int) $this->score_value;
    }

    public static function ordered()
    {
        return self::query()->orderBy('id')->get();
    }

    /**
     * flag_name => score_value, used by the rule engine.
     */
    public static function values(): array
    {
        return self::query()->pluck('score_value', 'flag_name')->all();
    }
}
