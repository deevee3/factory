<?php

namespace App\Services;

use App\Models\Action;
use App\Models\CheckIn;
use App\Models\Couple;
use App\Models\Keyword;
use App\Models\Rule;
use App\Models\Summary;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The rule engine behind Tether.
 *
 * Rules and keywords live in the database (tether_rules, tether_keywords) and
 * are seeded from PRD.md, so the behaviour can be changed without touching
 * code. The engine scores a couple, turns matching rules into suggested
 * actions, and writes the weekly and monthly summaries.
 */
class RuleEngine
{
    /**
     * Rules for a couple, each with whether its condition currently holds.
     */
    public static function rulesFor(Couple $couple): Collection
    {
        $checkIns = self::recentCheckIns($couple);
        $conflicts = $couple->conflicts()->get();

        return Rule::ordered()->get()
            ->map(fn (Rule $rule) => [
                'rule' => $rule,
                'matches' => self::conditionMatches($couple, $rule->condition(), $checkIns, $conflicts),
            ]);
    }

    /**
     * Run every rule for a couple and create the suggested actions that are
     * not already open. One open action per rule: a rule does not repeat
     * until the action is completed.
     */
    public static function runForCouple(Couple $couple): array
    {
        $checkIns = self::recentCheckIns($couple);
        $conflicts = $couple->conflicts()->get();
        $created = [];

        foreach (Rule::ordered()->get() as $rule) {
            if (! self::conditionMatches($couple, $rule->condition(), $checkIns, $conflicts)) {
                continue;
            }

            if ($couple->actions()->where('rule_id', $rule->id)->where('status', 'pending')->exists()) {
                continue;
            }

            $created[] = Action::create([
                'couple_id' => $couple->id,
                'rule_id' => $rule->id,
                'action_type' => $rule->action_type,
                'action_text' => $rule->action_text,
                'due_date' => Carbon::today()->addDays(3),
                'status' => 'pending',
            ]);
        }

        return $created;
    }

    /**
     * A rule condition against already-loaded check-ins and conflicts.
     */
    private static function conditionMatches(Couple $couple, array $condition, $checkIns, $conflicts): bool
    {
        $type = $condition['type'] ?? '';

        return match($type) {
            'stress_streak' => self::stressStreak($checkIns, $condition),
            'low_mood_both' => self::bothMoodsLow($checkIns, $condition),
            'conflict_keyword' => self::keywordHitsIn($conflicts) > 0,
            'need_keyword' => self::needsContain($checkIns, $condition),
            default => false,
        };
    }

    /**
     * Partner's stress at or above the threshold on `days` consecutive days.
     */
    private static function stressStreak($checkIns, array $condition): bool
    {
        $partner = $condition['partner'] ?? 'A';
        $threshold = (int) ($condition['threshold'] ?? 4);
        $required = (int) ($condition['days'] ?? 3);

        return self::longestRun(
            $checkIns->where('partner', $partner)->pluck('stress')->map(fn ($value) => (int) $value >= $threshold)
        ) >= $required;
    }

    /**
     * Both partners at or below the mood threshold on `days` consecutive days.
     */
    private static function bothMoodsLow($checkIns, array $condition): bool
    {
        $threshold = (int) ($condition['threshold'] ?? 2);
        $required = (int) ($condition['days'] ?? 2);

        $byDay = [];

        foreach ($checkIns as $checkIn) {
            $day = $checkIn->day->toDateString();
            $byDay[$day] = ($byDay[$day] ?? 0) + ((int) $checkIn->mood <= $threshold ? 1 : 0);
        }

        $days = self::sortedDays($byDay);
        $run = 0;
        $longest = 0;
        $previous = null;

        foreach ($days as $day) {
            if ($byDay[$day] >= 2) {
                if ($previous && Carbon::parse($previous)->addDay()->toDateString() === $day) {
                    $run++;
                } else {
                    $run = 1;
                }

                $longest = max($longest, $run);
                $previous = $day;
            } else {
                $run = 0;
                $previous = null;
            }
        }

        return $longest >= $required;
    }

    /**
     * Any watched keyword present in the stored conflict text.
     */
    private static function keywordHitsIn($conflicts): int
    {
        $hits = 0;

        foreach ($conflicts as $conflict) {
            $hits += count(self::conflictKeywordHits($conflict->issue_text));
        }

        return $hits;
    }

    /**
     * Keyword hits in one text, as the risk types from tether_keywords.
     */
    public static function conflictKeywordHits(string $text): array
    {
        $haystack = strtolower($text);
        $hits = [];

        foreach (Keyword::all() as $keyword) {
            if (str_contains($haystack, strtolower($keyword->keyword))) {
                $hits[] = $keyword->risk_type;
            }
        }

        return $hits;
    }

    /**
     * The conflict template from the PRD: what happened, what each one needs,
     * one next step.
     */
    public static function conflictTemplate(string $issue, string $needA, string $needB, string $nextStep): array
    {
        return [
            'What happened' => $issue,
            'What each one needs' => self::needsText($needA, $needB),
            'One next step' => $nextStep,
        ];
    }

    private static function needsText(string $needA, string $needB): string
    {
        $needs = array_filter([trim($needA), trim($needB)], fn (string $need) => $need !== '');

        return $needs === [] ? 'Not written yet.' : implode(' | ', $needs);
    }

    private static function needsContain($checkIns, array $condition): bool
    {
        foreach ($condition['keywords'] ?? [] as $keyword) {
            foreach ($checkIns as $checkIn) {
                if (str_contains(strtolower((string) $checkIn->need), strtolower($keyword))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Scores for the dashboard and the weekly summary.
     */
    public static function scores(Couple $couple, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $checkIns = $from
            ? CheckIn::where('couple_id', $couple->id)
                ->whereDate('day', '>=', $from)
                ->whereDate('day', '<=', $to)
                ->get()
            : self::recentCheckIns($couple);

        if ($checkIns->isEmpty()) {
            return [
                'relationship_score' => 0,
                'stress_score' => 0,
                'mood_score' => 0,
                'conflict_score' => 0,
                'check_ins' => 0,
            ];
        }

        $averageStress = (float) $checkIns->avg('stress');
        $averageMood = (float) $checkIns->avg('mood');
        $hits = self::keywordHitsIn($couple->conflicts()->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))->get());

        // PRD scoring rule: stress 100 - avg stress * 8, mood 100 - (5 - avg mood) * 4,
        // conflict 100 - keyword hits * 5, relationship = the average of the three.
        $stressScore = max(0, 100 - (int) round($averageStress * 8));
        $moodScore = max(0, 100 - (int) round((5 - $averageMood) * 4));
        $conflictScore = max(0, 100 - $hits * 5);

        return [
            'relationship_score' => (int) round(($stressScore + $moodScore + $conflictScore) / 3),
            'stress_score' => $stressScore,
            'mood_score' => $moodScore,
            'conflict_score' => $conflictScore,
            'check_ins' => $checkIns->count(),
        ];
    }

    /**
     * Check-ins from the last seven days, newest day first.
     */
    private static function recentCheckIns(Couple $couple)
    {
        return CheckIn::where('couple_id', $couple->id)
            ->whereDate('day', '>=', Carbon::today()->subDays(6))
            ->orderBy('day', 'desc')
            ->get();
    }

    private static function longestRun($booleans): int
    {
        $run = 0;
        $longest = 0;

        foreach ($booleans as $value) {
            $run = $value ? $run + 1 : 0;
            $longest = max($longest, $run);
        }

        return $longest;
    }

    private static function sortedDays(array $byDay): array
    {
        $days = array_keys($byDay);
        sort($days);

        return $days;
    }

    /**
     * Store a check-in (one per partner per day) and run the rules over it.
     */
    public static function saveCheckIn(Couple $couple, string $partner, int $mood, int $stress, ?string $concern, ?string $need, ?Carbon $day = null): CheckIn
    {
        $checkIn = CheckIn::updateOrCreate(
            [
                'couple_id' => $couple->id,
                'partner' => $partner,
                'day' => $day ?? Carbon::today(),
            ],
            [
                'mood' => $mood,
                'stress' => $stress,
                'concern' => $concern,
                'need' => $need,
            ]
        );

        self::runForCouple($couple);

        return $checkIn;
    }

    /**
     * The weekly summary: the stored scores plus the text the user copies into
     * the call with their partner.
     */
    public static function weeklySummary(Couple $couple): Summary
    {
        $start = Carbon::today()->startOfWeek();
        $end = min($start->copy()->endOfWeek(), Carbon::today());

        return self::storeSummary($couple, 'weekly', $start, $end);
    }

    /**
     * The monthly summary. Pilot only; Den staff review it afterwards.
     */
    public static function monthlySummary(Couple $couple): Summary
    {
        $start = Carbon::today()->startOfMonth();
        $end = min($start->copy()->endOfMonth(), Carbon::today());

        return self::storeSummary($couple, 'monthly', $start, $end);
    }

    private static function storeSummary(Couple $couple, string $period, Carbon $start, Carbon $end): Summary
    {
        $scores = self::scores($couple, $start, $end);
        $actions = $couple->actions()->orderBy('due_date')->get();

        $lines = [
            'Relationship score: '.$scores['relationship_score'],
            'Stress: '.$scores['stress_score'],
            'Mood: '.$scores['mood_score'],
            'Conflict: '.$scores['conflict_score'],
            'Check-ins: '.$scores['check_ins'],
            'Conflicts: '.$couple->conflicts()->whereDate('created_at', '>=', $start)->count(),
            'Actions completed: '.$actions->filter(fn (Action $action) => $action->isCompleted())->count(),
            'Suggested action: '.($actions->first()?->action_text ?? 'none yet'),
        ];

        return Summary::updateOrCreate(
            [
                'couple_id' => $couple->id,
                'type' => $period,
                'week_start' => $start,
            ],
            [
                'week_end' => $end,
                'summary_text' => implode("\n", $lines),
                'relationship_score' => $scores['relationship_score'],
                'stress_score' => $scores['stress_score'],
                'mood_score' => $scores['mood_score'],
                'conflict_score' => $scores['conflict_score'],
                'review_status' => 'pending',
            ]
        );
    }

    /**
     * The guided weekly prompts (Pilot): five questions at the couple's set
     * reminder time.
     */
    public static function guidedPrompts(Couple $couple): array
    {
        return [
            'What is one thing each of you needs this week? (ask at '.$couple->reminder_time.' '.$couple->timezone.')',
            'What would make this week easier?',
            'What is one thing you appreciated about each other?',
            'Where do you feel most disconnected?',
            'What is one small action you can take together?',
        ];
    }
}
