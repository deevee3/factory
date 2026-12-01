<?php

namespace Tests\Unit;

use App\Models\Couple;
use App\Models\Keyword;
use App\Models\Rule;
use App\Models\User;
use App\Services\RuleEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RuleEngineTest extends TestCase
{
    use RefreshDatabase;

    private function couple(): Couple
    {
        return Couple::create([
            'user_id' => User::create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'role' => 'user',
                'plan' => 'free',
            ])->id,
            'partner_a_name' => 'A',
            'partner_b_name' => 'B',
            'timezone' => 'UTC',
            'reminder_time' => '20:00',
        ]);
    }

    public function test_the_relationship_score_is_the_average_of_mood_and_low_stress(): void
    {
        $couple = $this->couple();

        Carbon::setTestNow(Carbon::parse('2026-12-03 12:00:00 UTC'));

        foreach ([0, 1, 2] as $offset) {
            RuleEngine::saveCheckIn($couple, 'A', 2, 4, 'work', 'help with bedtime', Carbon::today()->subDays($offset));
            RuleEngine::saveCheckIn($couple, 'B', 3, 3, 'money', 'more time together', Carbon::today()->subDays($offset));
        }

        $scores = RuleEngine::scores($couple);

        $this->assertSame(87, $scores['relationship_score']); // average of 72 (stress), 90 (mood), 100 (no conflict)
        $this->assertSame(72, $scores['stress_score']);
        $this->assertSame(90, $scores['mood_score']);
        $this->assertSame(6, $scores['check_ins']);

        Carbon::setTestNow();
    }

    public function test_a_streak_of_high_stress_matches_the_rule_and_one_day_does_not(): void
    {
        $couple = $this->couple();

        Rule::create([
            'condition_json' => json_encode(['type' => 'stress_streak', 'partner' => 'A', 'threshold' => 4, 'days' => 3]),
            'action_type' => 'Conversation prompt',
            'action_text' => 'Ask: "What would make this week easier?"',
            'priority' => 1,
        ]);

        foreach ([2, 1, 0] as $offset) {
            RuleEngine::saveCheckIn(
                $couple,
                'A',
                2,
                4,
                'work',
                'help with bedtime',
                Carbon::today()->subDays($offset)
            );
        }

        $this->assertTrue(RuleEngine::rulesFor($couple)->first()['matches']);

        // Break the streak: the third day from the end drops below the threshold.
        RuleEngine::saveCheckIn($couple, 'A', 2, 2, 'work', 'help with bedtime', Carbon::today()->subDays(2));

        $this->assertFalse(RuleEngine::rulesFor($couple)->first()['matches']);
    }

    public function test_conflict_wording_maps_to_the_risk_type_in_the_keyword_table(): void
    {
        Keyword::create(['keyword' => 'never', 'risk_type' => 'High conflict risk']);
        Keyword::create(['keyword' => 'shut out', 'risk_type' => 'Communication risk']);

        $hits = RuleEngine::conflictKeywordHits('You NEVER listen and I feel shut out.');

        $this->assertSame(['High conflict risk', 'Communication risk'], $hits);

        $this->assertSame([], RuleEngine::conflictKeywordHits('Nothing wrong today.'));
    }

    public function test_the_conflict_template_holds_the_three_prd_fields(): void
    {
        $template = RuleEngine::conflictTemplate(
            'You never help with the kids.',
            'help with bedtime',
            'more time together',
            'split the bedtime routine'
        );

        $this->assertSame(
            ['What happened', 'What each one needs', 'One next step'],
            array_keys($template)
        );

        $this->assertSame('You never help with the kids.', $template['What happened']);
        $this->assertSame('help with bedtime | more time together', $template['What each one needs']);
        $this->assertSame('split the bedtime routine', $template['One next step']);
    }

    public function test_guided_prompts_are_five_questions_for_the_week(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 12:00:00 UTC'));

        $couple = $this->couple();
        $prompts = RuleEngine::guidedPrompts($couple);

        $this->assertCount(5, $prompts);
        $this->assertStringContainsString('20:00', $prompts[0]);
        $this->assertStringContainsString('What would make this week easier?', $prompts[1]);

        Carbon::setTestNow();
    }
}
