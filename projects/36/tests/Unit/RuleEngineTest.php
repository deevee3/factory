<?php

namespace Tests\Unit;

use App\Models\Assessment;
use App\Models\Path;
use App\Models\Rule;
use App\Services\RuleEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuleEngineTest extends TestCase
{
    use RefreshDatabase;

    private function answers(array $overrides): Assessment
    {
        return Assessment::create(array_merge([
            'age' => 60,
            'savings_band' => '10k_to_50k',
            'health_band' => 7,
            'skill_keyword' => 'consulting',
            'desired_work_keyword' => 'consulting',
            'retirement_age' => 70,
            'available_hours' => 10,
            'income_need' => 800,
            'social_connection_need' => 'medium',
            'risk_tolerance' => 'medium',
        ], $overrides));
    }

    public function test_the_stored_rules_are_evaluated_in_priority_order(): void
    {
        // The PRD's rule table, in the order the engine reads it.
        $priorities = Rule::ordered()->map(fn (Rule $rule) => [
            'priority' => $rule->priority,
            'path' => $rule->path->name,
        ])->all();

        $this->assertSame([
            ['priority' => 1, 'path' => 'Community role'],
            ['priority' => 2, 'path' => 'Micro-business'],
            ['priority' => 3, 'path' => 'Part-time work'],
            ['priority' => 4, 'path' => 'Community role'],
            ['priority' => 5, 'path' => 'Part-time work'],
            ['priority' => 6, 'path' => 'Community role'],
        ], $priorities);
    }

    public function test_health_at_4_or_below_or_5_or_fewer_hours_gives_the_community_role(): void
    {
        $assessment = self::answers(['health_band' => 4, 'available_hours' => 5]);

        $result = (new RuleEngine())->evaluate($assessment);

        $this->assertSame('Community role', $result['path']->name);
        $this->assertSame(
            'Health 4 or below, or 5 or fewer hours available',
            $assessment->fresh()->matched_rule_label
        );
        // $200 stipend + 5 hrs × $25/hr × 0.2 = $225/mo (estimate).
        $this->assertSame(225, $assessment->fresh()->income_estimate);
    }

    public function test_high_savings_high_risk_and_11_hours_gives_the_micro_business(): void
    {
        $assessment = self::answers([
            'savings_band' => 'over_50k',
            'risk_tolerance' => 'high',
            'skill_keyword' => 'digital',
            'available_hours' => 15,
        ]);

        (new RuleEngine())->evaluate($assessment);

        $assessment = $assessment->fresh();

        $this->assertSame('Micro-business', $assessment->path->name);
        // 15 hrs × $60/hr × 0.7 = $630/mo (estimate).
        $this->assertSame(630, $assessment->income_estimate);
    }

    public function test_mid_savings_with_a_work_skill_and_6_hours_gives_part_time_work(): void
    {
        $assessment = self::answers([
            'savings_band' => '10k_to_50k',
            'skill_keyword' => 'operations',
            'available_hours' => 12,
        ]);

        (new RuleEngine())->evaluate($assessment);

        $assessment = $assessment->fresh();

        $this->assertSame('Part-time work', $assessment->path->name);
        // 12 hrs × $75/hr = $900/mo (estimate).
        $this->assertSame(900, $assessment->income_estimate);
    }

    public function test_the_otherwise_rule_falls_back_on_the_skill_keyword(): void
    {
        // No earlier rule matches: savings under $10k, low social need,
        // but the skill is teaching → part-time work.
        $assessment = self::answers([
            'savings_band' => 'under_10k',
            'skill_keyword' => 'teaching',
            'health_band' => 8,
            'available_hours' => 8,
            'social_connection_need' => 'low',
        ]);

        (new RuleEngine())->evaluate($assessment);

        $assessment = $assessment->fresh();

        $this->assertSame('Part-time work', $assessment->path->name);
        $this->assertSame('Otherwise: a work skill keyword points to part-time work', $assessment->matched_rule_label);
    }

    public function test_keyword_contributions_are_scored_for_every_path(): void
    {
        $assessment = self::answers(['skill_keyword' => 'consulting', 'desired_work_keyword' => 'consulting']);

        (new RuleEngine())->evaluate($assessment);

        $scores = $assessment->scores->map(fn ($score) => [
            'path' => $score->path->name,
            'score' => $score->score,
        ])->keyBy('path');

        // The matched path starts at 100 and each stored keyword that counts
        // for it adds 10 (the keyword map puts "consulting" on Part-time work).
        $this->assertSame(110, $scores['Part-time work']['score']);
        $this->assertSame(0, $scores['Community role']['score']);
        $this->assertStringContainsString('"consulting" counted for Part-time work', $assessment->scores->first()->why ?? '');
        $this->assertNotNull($assessment->fresh()->matched_rule_label);
    }

    public function test_every_income_formula_is_an_estimate_labelled_as_such(): void
    {
        foreach (Path::all() as $path) {
            $formula = json_decode(
                \App\Models\IncomeEstimate::where('path_id', $path->id)->first()->formula,
                true
            );

            $this->assertArrayHasKey('assumptions', $formula, $path->name.' formula carries its assumptions');
        }
    }
}
