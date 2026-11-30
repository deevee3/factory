<?php

namespace App\Services;

use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\Trip;

/**
 * Dock Decision's rule engine.
 *
 * Rules live in `lobster_rules`. Every saved trip is matched against them and
 * the matches are written to `lobster_recommendations`, ordered by the PRD's
 * top-3 display rule:
 *   1. a gear issue takes precedence (the gear call comes first),
 *   2. "sell today" comes second when the market price is $12/lb or higher,
 *   3. "wait for a better weather window" comes third in rain/wind with 10 or
 *      fewer lobsters.
 * Anything else that matched follows in rule-priority order.
 */
class RuleEngine
{
    /**
     * @return array{recommendations: array<Recommendation>, warnings: array<string>}
     */
    public function runForTrip(Trip $trip): array
    {
        $rules = Rule::orderBy('priority')->get();
        $price = $trip->effectiveMarketPrice();

        $warnings = [];

        if ($price === null) {
            $warnings[] = 'No market price recorded, so market-price rules were skipped for this trip.';
        }

        $matched = $rules->filter(fn (Rule $rule): bool => $rule->matches($trip));

        $ordered = [];

        // 1. Gear issue first. The gear call is chosen by the gear type, even
        // when the trip's catch is outside the rule's catch band — gear failure
        // risk outranks catch size (PRD top-3 display rule 1).
        $gear = $trip->openGearIssue();

        if ($gear !== null) {
            $gearRule = $rules->first(
                fn (Rule $rule): bool => $rule->gear_issue_condition === $gear
            );

            if ($gearRule) {
                $ordered[] = $gearRule;
            }
        }

        // 2. Sell today when the price is good.
        if ($price !== null && $price >= 12) {
            $sellRule = $rules->first(
                fn (Rule $rule): bool => str_contains(strtolower($rule->recommendation_text), 'sell today')
                    && ($rule->weather_condition === null || $rule->weather_condition === $trip->weather)
            );

            if ($sellRule) {
                $ordered[] = $sellRule;
            }
        }

        // 3. Bad weather and a small catch: wait.
        if ($trip->weather === 'rain_wind' && $trip->catch_count <= 10) {
            $waitRule = $rules->first(
                fn (Rule $rule): bool => str_contains(strtolower($rule->recommendation_text), 'wait')
                    && ($rule->weather_condition === null || $rule->weather_condition === $trip->weather)
                    && ($rule->catch_max === null || $trip->catch_count <= $rule->catch_max)
            );

            if ($waitRule) {
                $ordered[] = $waitRule;
            }
        }

        // Then everything else that matched, in rule-priority order.
        foreach ($matched as $rule) {
            $ordered[] = $rule;
        }

        $seen = [];
        $final = [];

        foreach ($ordered as $rule) {
            if (isset($seen[$rule->id])) {
                continue;
            }

            $seen[$rule->id] = true;
            $final[] = $rule;
        }

        Recommendation::where('trip_id', $trip->id)->delete();

        $recommendations = [];

        foreach ($final as $index => $rule) {
            $recommendations[] = Recommendation::create([
                'trip_id' => $trip->id,
                'rule_id' => $rule->id,
                'recommendation_text' => $rule->recommendation_text,
                'risk_warning' => $rule->risk_warning,
                'estimated_savings' => $rule->estimated_savings,
                'shown_on_dashboard' => $index < 3,
            ]);
        }

        $profile = $trip->user?->profile;

        if ($profile) {
            $profile->update(['last_recommendation_run_at' => now()]);
        }

        return [
            'recommendations' => $recommendations,
            'warnings' => $warnings,
        ];
    }
}
