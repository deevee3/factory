<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningSprint extends Model
{
    protected $table = 'learning_sprints';

    protected $fillable = [
        'goal_category',
        'level',
        'time_hours',
        'keywords_json',
        'tasks_json',
        'resources_json',
        'checkpoint',
        'fallback',
    ];

    protected function casts(): array
    {
        return [
            'tasks_json' => 'array',
            'resources_json' => 'array',
            'keywords_json' => 'array',
            'fallback' => 'boolean',
        ];
    }

    /**
     * Apply the Sprint Generation Rule stored in the database.
     *
     * Returns [rule, matched]. When the goal matches no keyword in the map,
     * the row flagged `fallback` is returned (the Data Analytics Beginner
     * rule), and `matched` is false so the UI can show the fallback note.
     */
    public static function matchRule(string $goalText, string $level, int $timeHours): array
    {
        $goal = strtolower(trim($goalText));

        $best = null;
        $bestScore = 0;

        foreach (self::all() as $rule) {
            $hits = 0;
            foreach ($rule->keywords_json ?? [] as $keyword) {
                if ($keyword !== '' && str_contains($goal, strtolower($keyword))) {
                    $hits++;
                }
            }

            if ($hits === 0) {
                continue;
            }

            $score = $hits * 10
                + (strcasecmp($rule->level, $level) === 0 ? 5 : 0)
                + ($rule->time_hours === $timeHours ? 2 : 0);

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $rule;
            }
        }

        if ($best === null) {
            $best = self::where('fallback', true)->first()
                ?? self::where('goal_category', 'Data Analytics')->where('level', 'Beginner')->first();
        }

        return [$best, $best !== null && $bestScore > 0];
    }
}
