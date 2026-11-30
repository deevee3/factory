<?php

namespace App\Services;

use App\Models\Rule;
use Illuminate\Support\Collection;

/**
 * The PRD's audit rules, applied server-side:
 *
 *   score per task:  real 0, theater 1, unclear 0.5
 *   fake-work score: sum of task scores / number of tasks * 100
 *   pattern:         the first rule (by priority) whose keyword appears in the
 *                    task text; no match means no pattern
 *   top patterns:    most frequent first, ties broken by rule priority
 */
class AuditScoring
{
    public const CATEGORY_SCORES = [
        'real' => 0.0,
        'theater' => 1.0,
        'unclear' => 0.5,
    ];

    public static function scoreFor(string $category): float
    {
        return self::CATEGORY_SCORES[$category] ?? self::CATEGORY_SCORES['unclear'];
    }

    /**
     * The theater pattern a task text matches, or null when no keyword hits.
     */
    public static function patternFor(string $taskText): ?string
    {
        return Rule::match($taskText)?->pattern;
    }

    public static function fakeWorkScore(Collection $tasks): float
    {
        if ($tasks->isEmpty()) {
            return 0.0;
        }

        $total = 0.0;

        foreach ($tasks as $task) {
            $total += self::scoreFor($task->category);
        }

        return round($total / $tasks->count() * 100, 1);
    }

    public static function topPatterns(Collection $tasks, int $limit = 3): array
    {
        $counts = [];

        foreach ($tasks as $task) {
            if ($task->pattern) {
                $counts[$task->pattern] = ($counts[$task->pattern] ?? 0) + 1;
            }
        }

        if ($counts === []) {
            return [];
        }

        $priorities = Rule::ordered()->pluck('priority', 'pattern')->all();

        $patterns = array_keys($counts);

        usort(
            $patterns,
            fn (string $a, string $b) => [$counts[$b], $priorities[$a] ?? 999] <=> [$counts[$a], $priorities[$b] ?? 999]
        );

        return array_slice($patterns, 0, $limit);
    }
}
