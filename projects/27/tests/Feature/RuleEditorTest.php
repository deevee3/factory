<?php

namespace Tests\Feature;

use App\Models\Rule;
use App\Models\Scenario;
use App\Models\Task;
use App\Models\Transcript;
use App\Models\User;
use Tests\TestCase;

class RuleEditorTest extends TestCase
{
    public function test_a_plain_user_cannot_open_the_rule_editor(): void
    {
        $user = User::factory()->create(['workos_id' => 'rule_visitor']);

        $response = $this->actingAs($user)->get('/rules');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
    }

    public function test_an_admin_sees_the_seeded_rules_and_scenarios(): void
    {
        $admin = User::factory()->admin()->create(['workos_id' => 'rule_admin']);

        $response = $this->actingAs($admin)->get('/rules');

        $response->assertOk();
        $response->assertSee('escalation');
        $response->assertSee('Gym cancellation');
        $response->assertSee('Internet bill haggle');
    }

    public function test_an_admin_adds_a_rule_and_it_immediately_changes_what_a_task_shows(): void
    {
        $admin = User::factory()->admin()->create(['workos_id' => 'rule_adder']);
        $owner = User::factory()->create(['workos_id' => 'rule_owner']);

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Dispute the medical bill',
            'category' => 'medical',
            'provider' => 'HealthFirst',
            'phone_number' => '555-0180',
            'status' => 'in_progress',
        ]);

        Transcript::create(['task_id' => $task->id, 'line' => 'Call escalated to a manager', 'timestamp' => now()]);

        $before = $this->actingAs($owner)->get(route('tasks.show', $task));
        $before->assertOk();
        // No rule matches "Call escalated to a manager" yet (the seeded rule
        // keyword is "escalation"), so nothing is flagged on the page.
        $this->assertStringNotContainsString('What the rules flagged', $before->getContent());

        $this->actingAs($admin)->post('/rules', [
            'keyword' => 'manager',
            'scenario' => 'Medical bill dispute',
            'hold_seconds' => 420,
            'outcome' => 'Escalated to a manager',
            'needs_user' => 'Confirm the claim number',
            'alert_rule' => 'alert',
        ]);

        $this->assertSame(5, Rule::count());

        $after = $this->actingAs($owner)->get(route('tasks.show', $task));
        $after->assertOk();
        $after->assertSee('Confirm the claim number');
    }

    public function test_an_admin_edits_a_rule_and_the_change_is_read_by_the_task_page(): void
    {
        $admin = User::factory()->admin()->create(['workos_id' => 'rule_editor']);
        $owner = User::factory()->create(['workos_id' => 'rule_editor_owner']);

        $rule = Rule::where('keyword', 'offer')->first();

        $this->actingAs($admin)->put(route('rules.update', $rule), [
            'keyword' => 'discount',
            'scenario' => 'Internet bill haggle',
            'hold_seconds' => 300,
            'outcome' => 'Discount offered',
            'needs_user' => 'Approve the discount',
            'alert_rule' => 'approve_reject',
        ]);

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Haggle the internet bill',
            'category' => 'internet',
            'provider' => 'WaveNet',
            'phone_number' => '555-0181',
            'status' => 'in_progress',
        ]);

        Transcript::create(['task_id' => $task->id, 'line' => 'They offered a 15% discount', 'timestamp' => now()]);

        $this->assertSame('Approve the discount', Rule::where('keyword', 'discount')->first()->needs_user);
        $this->assertTrue($task->fresh()->offerAwaitingDecision());

        $response = $this->actingAs($owner)->get(route('tasks.show', $task));
        $response->assertOk();
        $response->assertSee('Approve the discount');
    }

    public function test_an_admin_deletes_a_rule(): void
    {
        $admin = User::factory()->admin()->create(['workos_id' => 'rule_deleter']);

        $rule = Rule::where('keyword', 'confirmed')->first();

        $this->actingAs($admin)->delete(route('rules.destroy', $rule));

        $this->assertSame(3, Rule::count());
    }

    public function test_an_admin_changes_a_scenario_and_the_expected_hold_follows_it(): void
    {
        $admin = User::factory()->admin()->create(['workos_id' => 'scenario_editor']);
        $owner = User::factory()->create(['workos_id' => 'scenario_owner']);

        $scenario = Scenario::where('name', 'Gym cancellation')->first();

        $this->actingAs($admin)->put(route('scenarios.update', $scenario), [
            'name' => 'Gym cancellation',
            'keywords' => 'gym, cancel, membership',
            'hold_seconds' => 205,
            'outcome' => 'Cancellation confirmed',
            'needs_user' => null,
            'transcript_seed' => 'Dialing gym support line; On hold 3:25',
        ]);

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0182',
        ]);

        $response = $this->actingAs($owner)->get(route('tasks.show', $task));
        $response->assertOk();
        $response->assertSee('expected hold 205s', false);
    }

    public function test_a_rule_needs_a_keyword(): void
    {
        $admin = User::factory()->admin()->create(['workos_id' => 'rule_invalid']);

        $response = $this->actingAs($admin)->post('/rules', [
            'keyword' => '',
            'hold_seconds' => 100,
            'alert_rule' => 'alert',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
        $this->assertSame(4, Rule::count());
    }
}
