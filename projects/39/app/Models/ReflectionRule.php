<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReflectionRule extends Model
{
    protected $table = 'attention_repair_reflection_rules';

    protected $fillable = [
        'min_distractions',
        'max_distractions',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'min_distractions' => 'integer',
            'max_distractions' => 'integer',
        ];
    }

    /**
     * The end-screen message for a distraction count, taken from the seeded
     * rule table (0 / 1-3 / 4+).
     */
    public static function messageFor(int $distractionCount): string
    {
        $rule = self::where('min_distractions', '<=', $distractionCount)
            ->where('max_distractions', '>=', $distractionCount)
            ->orderBy('min_distractions')
            ->first();

        return $rule->message;
    }
}
