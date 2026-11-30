<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\User;
use Tests\TestCase;

class AgentDeskTest extends TestCase
{
    /** A queued task owned by a paying user and assigned to the given agent. */
    private function queuedTask(User $owner, User|null $agent): Task
    {
        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Haggle the internet bill',
            'category' => 'internet',
            'provider' => 'WaveNet',
            'phone_number' => '555-0199',
            'status' => 'queued',
            'assigned_agent_id' => $agent?->id,
        ]);

        return $task;
    }

    public function test_a_plain_user_cannot_open_the_agent_desk(): void
    {
        $user = User::factory()->create(['workos_id' => 'plain_user']);

        $response = $this->actingAs($user)->get('/agent-desk');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('agent', session('error'));
    }

    public function test_an_agent_can_open_the_desk_and_see_the_waiting_queue(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_queue']);
        $owner = User::factory()->create(['workos_id' => 'owner_queue', 'credits' => 1]);

        Task::create([
            'user_id' => $owner->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0198',
            'status' => 'queued',
            'assigned_agent_id' => null,
        ]);

        $response = $this->actingAs($agent)->get('/agent-desk');

        $response->assertOk();
        $response->assertSee('Waiting for an agent');
        $response->assertSee('Cancel the gym membership');
    }

    public function test_claiming_a_task_puts_it_on_the_agents_desk(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_claim']);
        $owner = User::factory()->create(['workos_id' => 'owner_claim']);

        $task = $this->queuedTask($owner, null);

        $response = $this->actingAs($agent)->post(route('agent.assign', $task));

        $response->assertRedirect(route('agent.workbench', $task));
        $this->assertSame($agent->id, $task->fresh()->assigned_agent_id);
        $this->assertStringContainsString('Assigned to', TaskEvent::orderBy('id', 'desc')->first()->message);
    }

    public function test_a_second_agent_cannot_work_a_task_another_agent_claimed(): void
    {
        $first = User::factory()->agent()->create(['workos_id' => 'agent_first']);
        $second = User::factory()->agent()->create(['workos_id' => 'agent_second']);
        $owner = User::factory()->create(['workos_id' => 'owner_second']);

        $task = $this->queuedTask($owner, $first);

        $this->actingAs($second)->get(route('agent.workbench', $task))->assertForbidden();
        $this->actingAs($second)->post(route('agent.transcript', $task), ['line' => 'Not my task'])->assertForbidden();
    }

    public function test_transcript_lines_are_stored_and_moved_to_in_progress(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_transcript']);
        $owner = User::factory()->create(['workos_id' => 'owner_transcript']);

        $task = $this->queuedTask($owner, $agent);

        $this->actingAs($agent)->post(route('agent.transcript', $task), ['line' => 'On hold 3:07 — IVR option 2 selected']);
        $this->actingAs($agent)->post(route('agent.transcript', $task), ['line' => 'Provider offers $10 discount']);

        $this->assertSame(2, $task->fresh()->transcripts->count());
        $this->assertSame('in_progress', $task->fresh()->status);

        $response = $this->actingAs($owner)->get(route('tasks.show', $task));
        $response->assertOk();
        $response->assertSee('On hold 3:07');
        $response->assertSee('Approve the offer', false);
        $response->assertSee('Reject the offer', false);
    }

    public function test_approving_or_rejecting_an_offer_clears_the_flag_and_logs_it(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_offer']);
        $owner = User::factory()->create(['workos_id' => 'owner_offer']);

        $task = $this->queuedTask($owner, $agent);

        $task->update(['needs_user' => true, 'needs_user_action' => 'Approve the $10 offer']);
        $task->transcripts()->create(['line' => 'Provider offers $10 discount', 'timestamp' => now(), 'agent_id' => $agent->id]);

        $response = $this->actingAs($owner)->post(route('tasks.decide', $task), ['decision' => 'reject']);

        $response->assertRedirect(route('tasks.show', $task));
        $this->assertFalse($task->fresh()->needs_user);
        $this->assertStringContainsString('rejected', TaskEvent::orderBy('id', 'desc')->first()->message);
    }

    public function test_deciding_without_an_offer_on_the_task_is_refused(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_nooffer']);
        $owner = User::factory()->create(['workos_id' => 'owner_nooffer']);

        $task = $this->queuedTask($owner, $agent);

        $response = $this->actingAs($owner)->post(route('tasks.decide', $task), ['decision' => 'approve']);

        $response->assertSessionHas('error');
        $this->assertSame('queued', $task->fresh()->status);
    }

    public function test_needs_user_is_flagged_with_the_exact_action_the_user_must_take(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_needs']);
        $owner = User::factory()->create(['workos_id' => 'owner_needs']);

        $task = $this->queuedTask($owner, $agent);

        $this->actingAs($agent)->post(route('agent.needs-user', $task), ['needs_user_action' => 'Upload the bill PDF']);

        $task = $task->fresh();
        $this->assertTrue($task->needs_user);
        $this->assertSame('needs_user', $task->status);
        $this->assertSame('Upload the bill PDF', $task->needs_user_action);

        $response = $this->actingAs($owner)->get(route('tasks.show', $task));
        $response->assertOk();
        $response->assertSee('Upload the bill PDF');
    }

    public function test_recording_an_outcome_closes_the_task_and_reaches_the_outcome_inbox(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_outcome']);
        $owner = User::factory()->create(['workos_id' => 'owner_outcome']);

        $task = $this->queuedTask($owner, $agent);

        $this->actingAs($agent)->post(route('agent.outcome', $task), [
            'outcome' => 'Cancellation confirmed, reference 4471',
            'next_steps' => 'Check the next statement for a final charge.',
        ]);

        $task = $task->fresh();
        $this->assertSame('completed', $task->status);
        $this->assertSame('Cancellation confirmed, reference 4471', $task->outcome);

        $response = $this->actingAs($owner)->get('/outcomes');
        $response->assertOk();
        $response->assertSee('Cancellation confirmed, reference 4471');
        $response->assertSee('Check the next statement for a final charge.');
    }

    public function test_an_uncallable_task_returns_the_credit_and_logs_the_refund(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_fail']);
        $owner = User::factory()->create(['workos_id' => 'owner_fail', 'credits' => 0]);

        $task = $this->queuedTask($owner, $agent);

        $this->actingAs($agent)->post(route('agent.fail', $task), ['reason' => 'Provider line disconnected four times']);

        $task = $task->fresh();
        $this->assertSame('failed', $task->status);
        $this->assertStringContainsString('Not completed', $task->outcome);
        $this->assertSame(1, $owner->fresh()->credits);
        $this->assertStringContainsString('refund eligible', TaskEvent::orderBy('id', 'desc')->first()->message);
    }

    public function test_an_agent_can_change_the_task_status(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_status']);
        $owner = User::factory()->create(['workos_id' => 'owner_status']);

        $task = $this->queuedTask($owner, $agent);

        $this->actingAs($agent)->post(route('agent.status', $task), ['status' => 'in_progress']);

        $this->assertSame('in_progress', $task->fresh()->status);
    }

    public function test_an_invalid_status_is_rejected(): void
    {
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_badstatus']);
        $owner = User::factory()->create(['workos_id' => 'owner_badstatus']);

        $task = $this->queuedTask($owner, $agent);

        $response = $this->actingAs($agent)->post(route('agent.status', $task), ['status' => 'teleported']);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
        $this->assertSame('queued', $task->fresh()->status);
    }
}
