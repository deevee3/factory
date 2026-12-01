<?php

namespace Tests\Unit;

use App\Models\Team;
use App\Models\RuleOverride;
use App\Services\UndoRules;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UndoRulesTest extends TestCase
{
    use RefreshDatabase;

    private function rules(): UndoRules
    {
        $this->seed(DatabaseSeeder::class);

        return app(UndoRules::class);
    }

    public function test_shipped_rules_decide_reversibility(): void
    {
        $rules = $this->rules();

        $this->assertTrue($rules->resolveRule('draft_email')['reversible']);
        $this->assertTrue($rules->resolveRule('schedule_meeting')['reversible']);
        $this->assertFalse($rules->resolveRule('move_money')['reversible']);
        $this->assertSame('irreversible: transfer already executed', $rules->resolveRule('move_money')['undo_behavior']);
    }

    public function test_an_unknown_action_type_has_no_undo_rule(): void
    {
        $rule = $this->rules()->resolveRule('delete_customer');

        $this->assertFalse($rule['reversible']);
        $this->assertNull($rule['action_rule_id']);
        $this->assertStringContainsString('no undo rule shipped', $rule['undo_behavior']);
    }

    public function test_team_overrides_win_over_shipped_rules_for_that_team_only(): void
    {
        $rules = $this->rules();
        $team = Team::create(['name' => 'Strict Team', 'plan' => 'paid_pilot']);
        $other = Team::create(['name' => 'Normal Team', 'plan' => 'free_demo']);

        RuleOverride::create([
            'team_id' => $team->id,
            'action_type' => 'draft_email',
            'reversible' => false,
            'undo_behavior' => 'Team policy: sent emails cannot be recalled.',
        ]);

        $this->assertFalse($rules->resolveRule('draft_email', $team)['reversible']);
        $this->assertTrue($rules->resolveRule('draft_email', $other)['reversible']);
    }

    public function test_effect_type_matches_the_action_type(): void
    {
        $rules = $this->rules();

        $this->assertSame('email_sent', $rules->effectTypeFor('draft_email'));
        $this->assertSame('meeting_added', $rules->effectTypeFor('schedule_meeting'));
        $this->assertSame('transfer_recorded', $rules->effectTypeFor('move_money'));
        $this->assertSame('generic_effect', $rules->effectTypeFor('unknown_type'));
    }
}
