<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\User;
use Tests\TestCase;

class TaskTest extends TestCase
{
    public function test_a_task_cannot_be_created_without_a_phone_number(): void
    {
        $user = User::factory()->create(['workos_id' => 'caller_no_phone']);

        $response = $this->actingAs($user)->post('/tasks', [
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
        $this->assertSame(0, Task::count());
    }

    public function test_creating_a_task_stores_it_as_a_draft_and_logs_it(): void
    {
        $user = User::factory()->create(['workos_id' => 'caller_one', 'credits' => 1]);

        $response = $this->actingAs($user)->post('/tasks', [
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0142',
            'account_number' => 'GL-8891',
            'desired_outcome' => 'Membership cancelled, no final bill',
            'constraints' => 'No annual fee',
            'notes' => 'Member since 2021',
        ]);

        $task = Task::first();

        $response->assertRedirect(route('tasks.show', $task));
        $this->assertSame('draft', $task->status);
        $this->assertSame('FitLife Gym', $task->provider);
        $this->assertSame(1, $user->fresh()->credits); // nothing consumed yet
        $this->assertSame('Task created as a draft.', TaskEvent::first()->message);
    }

    public function test_the_task_page_shows_the_expected_hold_and_the_task_details(): void
    {
        $user = User::factory()->create(['workos_id' => 'caller_hold']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Haggle the internet bill',
            'category' => 'internet',
            'provider' => 'WaveNet',
            'phone_number' => '555-0143',
        ]);

        $response = $this->actingAs($user)->get(route('tasks.show', $task));

        $response->assertOk();
        $response->assertSee('expected hold 245s', false);
        $response->assertSee('WaveNet');
        $response->assertSee('Call transcript');
    }

    public function test_submitting_without_a_credit_sends_the_user_to_billing_and_queues_nothing(): void
    {
        $user = User::factory()->create(['workos_id' => 'caller_broke']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0144',
        ]);

        $response = $this->actingAs($user)->post(route('tasks.submit', $task));

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame('draft', $task->fresh()->status);
        $this->assertStringContainsString('no call credits', strtolower(TaskEvent::orderBy('id', 'desc')->first()->message));
    }

    public function test_submitting_with_a_credit_queues_the_task_and_assigns_an_agent(): void
    {
        $user = User::factory()->create(['workos_id' => 'caller_paid', 'credits' => 3]);
        $agent = User::factory()->agent()->create(['workos_id' => 'agent_one']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Dispute the medical bill',
            'category' => 'medical',
            'provider' => 'HealthFirst',
            'phone_number' => '555-0145',
        ]);

        $response = $this->actingAs($user)->post(route('tasks.submit', $task));

        $response->assertRedirect(route('tasks.show', $task));
        $this->assertSame('queued', $task->fresh()->status);
        $this->assertSame($agent->id, $task->fresh()->assigned_agent_id);
        $this->assertSame(2, $user->fresh()->credits);
    }

    public function test_a_task_with_no_phone_number_cannot_be_submitted_even_with_credits(): void
    {
        $user = User::factory()->create(['workos_id' => 'caller_missing_number', 'credits' => 1]);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Call the utility company',
            'category' => 'other',
            'provider' => 'PowerCo',
            'phone_number' => '',
        ]);

        $response = $this->actingAs($user)->post(route('tasks.submit', $task));

        $response->assertRedirect(route('tasks.show', $task));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('phone number', strtolower(session('error')));
        $this->assertSame(1, $user->fresh()->credits);
    }

    public function test_the_owner_can_edit_a_task(): void
    {
        $user = User::factory()->create(['workos_id' => 'caller_editor']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0146',
        ]);

        $response = $this->actingAs($user)->put(route('tasks.update', $task), [
            'title' => 'Cancel the gym membership and ask for a refund',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0147',
            'constraints' => 'Refund for the last month',
        ]);

        $response->assertRedirect(route('tasks.show', $task));
        $this->assertSame('555-0147', $task->fresh()->phone_number);
    }

    public function test_another_user_cannot_open_someone_elses_task(): void
    {
        $owner = User::factory()->create(['workos_id' => 'owner_one']);
        $intruder = User::factory()->create(['workos_id' => 'intruder_one']);

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0148',
        ]);

        $this->actingAs($intruder)->get(route('tasks.show', $task))->assertNotFound();
    }

    public function test_a_user_can_close_a_task_and_only_failed_tasks_can_be_retried(): void
    {
        $user = User::factory()->create(['workos_id' => 'caller_closer']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0149',
        ]);

        $this->actingAs($user)->post(route('tasks.retry', $task))->assertSessionHas('error');
        $this->assertSame('draft', $task->fresh()->status);

        $this->actingAs($user)->post(route('tasks.resolve', $task))->assertSessionHas('status');
        $this->assertSame('completed', $task->fresh()->status);
    }
}
