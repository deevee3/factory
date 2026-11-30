<?php

namespace Tests\Unit;

use App\Models\Rule;
use App\Models\Task;
use App\Models\Transcript;
use App\Models\User;
use Tests\TestCase;

/**
 * The task lifecycle and the rule-driven alerts, tested against the real
 * tables (hold_agent_tasks, hold_agent_rules, hold_agent_scenarios) that the
 * admin edits in the rule editor.
 */
class TaskLifecycleTest extends TestCase
{
    public function test_a_task_shows_the_expected_hold_time_from_the_scenario_it_matches(): void
    {
        $user = User::factory()->create(['workos_id' => 'unit_gym']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife',
            'phone_number' => '555-0100',
        ]);

        // 187 comes from the seeded hold_agent_scenarios row, not from code.
        $this->assertSame(187, $task->expectedHoldSeconds());
    }

    public function test_a_task_with_no_matching_scenario_has_no_expected_hold_time(): void
    {
        $user = User::factory()->create(['workos_id' => 'unit_other']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Ask the landlord about the parking spot',
            'category' => 'other',
            'provider' => 'Landlord',
            'phone_number' => '555-0101',
        ]);

        $this->assertNull($task->expectedHoldSeconds());
    }

    public function test_rules_matched_against_the_transcript_produce_alerts(): void
    {
        $user = User::factory()->create(['workos_id' => 'unit_haggle']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Haggle the internet bill',
            'category' => 'internet',
            'provider' => 'WaveNet',
            'phone_number' => '555-0102',
        ]);

        Transcript::create([
            'task_id' => $task->id,
            'line' => 'Provider offers $10 discount',
            'timestamp' => now(),
        ]);

        $alerts = $task->alerts();

        $this->assertNotEmpty($alerts);
        $this->assertTrue($task->offerAwaitingDecision());
        $this->assertContains('offer', array_column($alerts, 'keyword'));
        $this->assertStringContainsString('Approve or reject the offer', $alerts[0]['message']);
    }

    public function test_a_rule_with_alert_rule_none_never_shows_an_alert(): void
    {
        $user = User::factory()->create(['workos_id' => 'unit_confirmed']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife',
            'phone_number' => '555-0103',
        ]);

        Transcript::create([
            'task_id' => $task->id,
            'line' => 'Agent says cancellation confirmed',
            'timestamp' => now(),
        ]);

        foreach ($task->alerts() as $alert) {
            $this->assertNotSame('confirmed', $alert['keyword']);
        }

        $this->assertCount(0, array_filter($task->alerts(), fn (array $alert) => $alert['keyword'] === 'confirmed'));
    }

    public function test_submitting_consumes_one_credit_and_queues_the_task(): void
    {
        $user = User::factory()->create(['workos_id' => 'unit_credit', 'credits' => 2]);
        $agent = User::factory()->agent()->create(['workos_id' => 'unit_agent']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Dispute the medical bill',
            'category' => 'medical',
            'provider' => 'HealthFirst',
            'phone_number' => '555-0104',
        ]);

        $submitted = $task->submit($user);

        $this->assertNotNull($submitted);
        $this->assertSame('queued', $task->status);
        $this->assertSame($agent->id, $task->assigned_agent_id);
        $this->assertSame(1, $user->fresh()->credits);
    }

    public function test_a_task_without_a_phone_number_can_never_be_queued(): void
    {
        $user = User::factory()->create(['workos_id' => 'unit_no_phone', 'credits' => 3]);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Call the utility company',
            'category' => 'other',
            'provider' => 'PowerCo',
            'phone_number' => '',
        ]);

        $this->assertNull($task->submit($user));
        $this->assertSame('draft', $task->status);
        $this->assertSame(3, $user->fresh()->credits);
    }

    public function test_queueing_starts_only_when_the_user_has_a_credit(): void
    {
        $user = User::factory()->create(['workos_id' => 'unit_broke']);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife',
            'phone_number' => '555-0105',
        ]);

        $this->assertNull(Task::queueFirstReadyTask($user));
        $this->assertSame('draft', Task::first()->status);
    }

    public function test_an_admin_editing_a_rule_changes_the_alert_shown(): void
    {
        Rule::create([
            'keyword' => 'manager',
            'scenario' => 'Medical bill dispute',
            'hold_seconds' => 400,
            'outcome' => 'Escalated to a manager',
            'needs_user' => 'Confirm the claim number',
            'alert_rule' => 'alert',
        ]);

        $user = User::factory()->create(['workos_id' => 'unit_rule_edit']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Dispute the medical bill',
            'category' => 'medical',
            'provider' => 'HealthFirst',
            'phone_number' => '555-0106',
        ]);

        Transcript::create([
            'task_id' => $task->id,
            'line' => 'Call escalated to a manager',
            'timestamp' => now(),
        ]);

        $keywords = array_column($task->alerts(), 'keyword');

        $this->assertContains('manager', $keywords);
    }
}
