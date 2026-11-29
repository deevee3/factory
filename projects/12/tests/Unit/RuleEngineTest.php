<?php

namespace Tests\Unit;

use App\Models\Card;
use App\Models\Team;
use App\Services\RuleEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuleEngineTest extends TestCase
{
    use RefreshDatabase;

    private function teamWithDefaults(): array
    {
        $team = Team::create(['name' => 'Engine test team', 'plan' => 'free', 'billing_status' => 'none']);
        $card = $team->seedDefaults();

        return [$team, $card];
    }

    public function test_an_allowed_category_within_budget_scores_zero_and_approves(): void
    {
        [$team, $card] = $this->teamWithDefaults();

        $result = (new RuleEngine($team))->evaluate($card, 50, 'GitHub Copilot', 'software');

        $this->assertSame(0, $result['score']);
        $this->assertSame('approve', $result['decision']);
        $this->assertSame(50.0, $result['approved_amount']);
    }

    public function test_over_daily_limit_scores_60_and_limits_to_the_card_max_amount(): void
    {
        [$team, $card] = $this->teamWithDefaults();

        $result = (new RuleEngine($team))->evaluate($card, 250, 'AWS', 'cloud');

        $this->assertSame(60, $result['score']);
        $this->assertSame('limit', $result['decision']);
        $this->assertSame(100.0, $result['approved_amount']); // min(500, 200, 100)
    }

    public function test_denied_category_and_fraud_keyword_score_120_and_deny_with_a_flag_reason(): void
    {
        [$team, $card] = $this->teamWithDefaults();

        $result = (new RuleEngine($team))->evaluate($card, 100, 'GiftCardShop', 'gift cards');
        $engine = new RuleEngine($team);

        $this->assertSame(120, $result['score']);
        $this->assertSame('deny', $result['decision']);
        $this->assertContains('fraud_keyword (+40)', $result['reasons']);
        $this->assertContains('denied_category (+80)', $result['reasons']);
        $this->assertSame('high', $engine->flagSeverity($result['reasons']));
    }

    public function test_amount_over_remaining_budget_denies_before_any_limiting(): void
    {
        [$team, $card] = $this->teamWithDefaults();

        $result = (new RuleEngine($team))->evaluate($card, 600, 'AWS', 'cloud');

        $this->assertSame('deny', $result['decision']);
        $this->assertSame(0.0, $result['approved_amount']);
        $this->assertContains('amount_over_budget (+100)', $result['reasons']);
    }

    public function test_more_than_half_the_budget_adds_20(): void
    {
        [$team, $card] = $this->teamWithDefaults();

        $result = (new RuleEngine($team))->evaluate($card, 260, 'TravelCo', 'travel');

        // +60 daily limit and +20 over half of the $500 budget.
        $this->assertSame(80, $result['score']);
        $this->assertSame('deny', $result['decision']);
    }

    public function test_a_disabled_rule_is_skipped_by_the_engine(): void
    {
        [$team, $card] = $this->teamWithDefaults();

        $team->rules()->where('condition_type', 'amount_over_daily_limit')->first()->update(['enabled' => false]);

        $result = (new RuleEngine($team))->evaluate($card, 250, 'AWS', 'cloud');

        $this->assertSame(0, $result['score']);
        $this->assertSame('approve', $result['decision']);
    }

    public function test_a_deleted_rule_is_gone_and_a_new_rule_changes_the_score(): void
    {
        [$team, $card] = $this->teamWithDefaults();

        $team->rules()->where('condition_type', 'fraud_keyword')->delete();

        $result = (new RuleEngine($team))->evaluate($card, 100, 'GiftCardShop', 'gift cards');
        $this->assertSame(80, $result['score']);

        \App\Models\Rule::create([
            'team_id' => $team->id,
            'condition_type' => 'fraud_keyword',
            'condition_value' => null,
            'score' => 10,
            'action' => 'score',
            'enabled' => true,
        ]);

        $result = (new RuleEngine($team))->evaluate($card, 100, 'GiftCardShop', 'gift cards');
        $this->assertSame(90, $result['score']);
    }
}
