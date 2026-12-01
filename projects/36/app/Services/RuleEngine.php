<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\IncomeEstimate;
use App\Models\Keyword;
use App\Models\Path;
use App\Models\PathScore;
use App\Models\Rule;

/**
 * The server-side rule engine from the PRD: stored rules in
 * second_act_rules are evaluated in priority order, the first match sets the
 * path, keyword contributions are scored, and the income estimate comes from
 * the stored formula. Every figure it produces is an estimate, not advice.
 */
class RuleEngine
{
    public function evaluate(Assessment $assessment): array
    {
        $matchedRule = null;

        foreach (Rule::ordered() as $rule) {
            $condition = is_string($rule->condition) ? json_decode($rule->condition, true) : $rule->condition;

            if (self::conditionPasses($condition ?? [], $assessment)) {
                $matchedRule = $rule;
                break;
            }
        }

        $path = $matchedRule ? Path::find($matchedRule->path_id) : null;

        $keywordContributions = [];
        $scores = [];

        foreach (Path::all() as $candidatePath) {
            $score = ($path && $candidatePath->id === $path->id) ? 100 : 0;
            $why = $path && $candidatePath->id === $path->id
                ? 'Rule matched: '.$matchedRule->condition_label
                : null;

            foreach (Keyword::where('path_id', $candidatePath->id)->get() as $keyword) {
                if (! self::keywordPresent($keyword->keyword, $assessment)) {
                    continue;
                }

                $condition = $keyword->condition ? (is_string($keyword->condition) ? json_decode($keyword->condition, true) : $keyword->condition) : [];

                if (! self::conditionPasses($condition, $assessment)) {
                    continue;
                }

                $score += 10;
                $keywordContributions[] = [
                    'keyword' => $keyword->keyword,
                    'path' => $candidatePath->name,
                    'condition' => $keyword->condition_label,
                ];
                $why = ($why ? $why.'; ' : '').'"'.$keyword->keyword.'" counted for '.$candidatePath->name;
            }

            $scores[$candidatePath->id] = ['path' => $candidatePath, 'score' => $score, 'why' => $why];

            PathScore::updateOrCreate(
                ['assessment_id' => $assessment->id, 'path_id' => $candidatePath->id],
                ['matched_rule_id' => $matchedRule?->id, 'score' => $score, 'why' => $why]
            );
        }

        $estimate = IncomeEstimate::where('path_id', $path?->id)->first();
        $incomeEstimate = $estimate ? $estimate->forHours($assessment->available_hours) : 0;

        $assessment->update([
            'path_id' => $path?->id,
            'matched_rule_label' => $matchedRule?->condition_label,
            'income_estimate' => $incomeEstimate,
        ]);

        return [
            'path' => $path,
            'matched_rule' => $matchedRule,
            'scores' => $scores,
            'keyword_contributions' => $keywordContributions,
            'income_estimate' => $incomeEstimate,
            'income_formula' => $estimate?->formula_label,
        ];
    }

    private static function conditionPasses(array $condition, Assessment $assessment): bool
    {
        if (isset($condition['clauses'])) {
            $logic = ($condition['logic'] ?? 'and') === 'or' ? 'any' : 'all';
            $results = array_map(
                fn (array $clause) => self::conditionPasses($clause, $assessment),
                $condition['clauses']
            );

            return $logic === 'any' ? in_array(true, $results, true) : ! in_array(false, $results, true);
        }

        if (! isset($condition['field'])) {
            return true; // an empty condition is the "otherwise" rule
        }

        $value = $assessment->{$condition['field']} ?? null;
        $expected = $condition['value'] ?? null;

        return match($condition['op'] ?? 'eq') {
            'eq' => $value === $expected,
            'in' => in_array($value, (array) $expected, true),
            'lte' => (float) $value <= (float) $expected,
            'gte' => (float) $value >= (float) $expected,
            'lt' => (float) $value < (float) $expected,
            'gt' => (float) $value > (float) $expected,
            default => false,
        };
    }

    private static function keywordPresent(string $keyword, Assessment $assessment): bool
    {
        return strtolower($assessment->skill_keyword) === strtolower($keyword)
            || strtolower($assessment->desired_work_keyword) === strtolower($keyword);
    }
}
