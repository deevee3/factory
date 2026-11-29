<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuleTest extends TestCase
{
    use RefreshDatabase;

    private function team(string $plan = 'free'): Team
    {
        $user = User::factory()->create(['workos_id' => 'user_rules_'.$plan]);
        $team = Team::forUser($user);
        $team->update(['plan' => $plan, 'billing_status' => $plan === 'free' ? 'none' : 'active']);

        return $team;
    }

    public function test_a_free_team_can_read_the_rules_but_cannot_edit_them(): void
    {
        $team = $this->team('free');

        $this->actingAs($team->user)->get('/rules')->assertOk();

        $response = $this->actingAs($team->user)->post('/rules', [
            'condition_type' => 'fraud_keyword',
            'score' => 30,
            'action' => 'score',
        ]);

        $response->assertForbidden();
        $this->assertSame(6, $team->rules()->count());
    }

    public function test_a_paid_team_can_add_a_rule_and_the_engine_uses_it(): void
    {
        $team = $this->team('starter');

        $response = $this->actingAs($team->user)->post('/rules', [
            'condition_type' => 'fraud_keyword',
            'condition_value' => null,
            'score' => 100,
            'action' => 'score',
        ]);

        $response->assertRedirect('/rules');
        $this->assertSame(7, $team->rules()->count());

        // The new rule is used by the next request: 'crypto' hits the seeded
        // fraud keyword rule (+40) and the new one (+100).
        $card = $team->cards()->first();
        $result = $team->engine()->evaluate($card, 50, 'Crypto Exchange', 'software');
        $this->assertSame(140, $result['score']);
        $this->assertSame('deny', $result['decision']);
    }

    public function test_a_paid_team_can_edit_disable_and_delete_a_rule(): void
    {
        $team = $this->team('growth');
        $rule = $team->rules()->where('condition_type', 'amount_over_daily_limit')->first();

        $this->actingAs($team->user)->put('/rules/'.$rule->id, [
            'condition_type' => 'amount_over_daily_limit',
            'condition_value' => null,
            'score' => 10,
            'action' => 'score',
        ])->assertRedirect('/rules');

        $this->actingAs($team->user)->post('/rules/'.$rule->id.'/toggle')->assertRedirect('/rules');
        $rule->refresh();
        $this->assertSame(10, $rule->score);
        $this->assertFalse($rule->enabled);

        $this->actingAs($team->user)->delete('/rules/'.$rule->id)->assertRedirect('/rules');
        $this->assertSame(5, $team->rules()->count());

        // Every stored change is in the audit trail.
        $actions = $team->auditEvents()->pluck('action')->all();
        $this->assertContains('rule_updated: amount_over_daily_limit now +10', $actions);
        $this->assertContains('rule_disabled: amount_over_daily_limit', $actions);
        $this->assertContains('rule_deleted: amount_over_daily_limit', $actions);
    }

    public function test_a_paid_team_can_add_a_keyword_and_a_merchant_category(): void
    {
        $team = $this->team('enterprise');

        $this->actingAs($team->user)->post('/rules/keywords', ['keyword' => 'bitcoin', 'type' => 'fraud'])->assertRedirect('/rules');
        $this->actingAs($team->user)->post('/rules/categories', ['name' => 'cryptocurrency', 'status' => 'denied'])->assertRedirect('/rules');

        $this->assertSame(12, $team->keywords()->count());
        $this->assertSame(13, $team->merchantCategories()->count());

        $card = $team->cards()->first();
        // 'crypto' is a fraud keyword and 'crypto' is a denied category.
        $result = $team->engine()->evaluate($card, 10, 'Crypto Exchange', 'crypto');
        $this->assertSame(120, $result['score']); // +40 keyword, +80 denied category
        $this->assertSame('deny', $result['decision']);
    }

    public function test_rule_editing_is_scoped_to_the_own_team(): void
    {
        $team = $this->team('starter');
        $rule = $team->rules()->first();

        $other = User::factory()->create(['workos_id' => 'user_other_rules']);
        $otherTeam = Team::forUser($other);
        $otherTeam->update(['plan' => 'starter', 'billing_status' => 'active']);

        $this->actingAs($other)->delete('/rules/'.$rule->id)->assertForbidden();
        $this->assertSame(6, $team->rules()->count());
    }
}
