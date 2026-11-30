<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\CalendarEvent;
use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReminderAndTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_a_reminder_to_a_calendar_event_creates_a_task_and_logs_it(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'reminder_user']);
        DemoData::seed($user);

        $event = CalendarEvent::where('user_id', $user->id)->first();

        $response = $this->actingAs($user)->post('/calendar/events/'.$event->id.'/reminder', [
            'note' => 'Prep the kickoff brief',
        ]);

        $response->assertRedirect('/calendar');

        $task = Task::where('user_id', $user->id)->where('title', 'Prep the kickoff brief')->first();

        $this->assertNotNull($task);
        $this->assertSame('high', $task->priority);
        $this->assertSame('reminder', Action::where('user_id', $user->id)->where('action_type', 'reminder')->first()->action_type);
    }

    public function test_snoozing_a_calendar_event_creates_a_review_task_in_the_future(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'snooze_event_user']);
        DemoData::seed($user);

        $event = CalendarEvent::where('user_id', $user->id)->first();

        $this->actingAs($user)->post('/calendar/events/'.$event->id.'/snooze', ['hours' => 3]);

        $task = Task::where('user_id', $user->id)->where('title', 'Review '.$event->title)->first();

        $this->assertNotNull($task);
        $this->assertTrue($task->due_at->gt(now()->addHours(2)));
    }

    public function test_task_actions_update_the_task_and_write_the_activity_log(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'task_user']);

        $task = Task::create(['user_id' => $user->id, 'title' => 'Renew domain', 'due_at' => now()->addDays(2), 'status' => 'open']);

        $this->actingAs($user)->post('/tasks/'.$task->id.'/complete');
        $this->assertSame('done', $task->refresh()->status);

        $this->actingAs($user)->post('/tasks/'.$task->id.'/snooze', ['hours' => 24]);
        $this->assertSame('open', $task->refresh()->status);
        $this->assertTrue($task->due_at->gt(now()));

        $types = Action::where('user_id', $user->id)->pluck('action_type')->all();

        $this->assertContains('task', $types);
        $this->assertContains('snooze', $types);
    }

    public function test_reminders_can_be_snoozed_completed_and_deleted(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'reminder_actions_user']);
        DemoData::seed($user);

        $reminder = Reminder::create([
            'user_id' => $user->id,
            'due_at' => now()->addHours(2),
            'message' => 'Chase the overdue invoice',
            'status' => 'scheduled',
        ]);

        $this->actingAs($user)->post('/reminders/'.$reminder->id.'/snooze', ['hours' => 12]);
        $reminder->refresh();
        $this->assertSame('snoozed', $reminder->status);
        $this->assertTrue($reminder->due_at->gt(now()->addHours(11)));

        $this->actingAs($user)->post('/reminders/'.$reminder->id.'/complete');
        $this->assertSame('completed', $reminder->refresh()->status);

        $this->actingAs($user)->delete('/reminders/'.$reminder->id);
        $this->assertSame(0, Reminder::where('id', $reminder->id)->count());

        $statuses = Action::where('user_id', $user->id)->where('action_type', 'reminder')->pluck('status')->all();

        $this->assertContains('snoozed', $statuses);
        $this->assertContains('completed', $statuses);
        $this->assertContains('deleted', $statuses);
    }
}
