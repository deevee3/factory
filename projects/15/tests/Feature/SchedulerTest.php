<?php

namespace Tests\Feature;

use App\Models\Reminder;
use App\Models\Suggestion;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_scheduler_lists_the_background_rule_command(): void
    {
        Artisan::call('schedule:list');
        $output = Artisan::output();

        // RULE_SCHEDULE_MINUTES=60 in the test environment means an hourly run.
        $this->assertStringContainsString('afterthought:run-rules', $output);
        $this->assertStringContainsString('0 * * * *', $output);
    }

    public function test_a_scheduled_run_creates_suggestions_and_reminders_for_a_pro_user(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'pro_scheduled_user']);
        DemoData::seed($user);
        \App\Models\Profile::where('user_id', $user->id)->update(['plan' => 'pro', 'import_limit' => null]);

        $free = User::factory()->create(['workos_user_id' => 'free_scheduled_user']);
        DemoData::seed($free);

        Artisan::call('afterthought:run-rules');

        $this->assertGreaterThan(0, Suggestion::where('user_id', $user->id)->count());
        $this->assertSame(0, Suggestion::where('user_id', $free->id)->count());

        // An accepted suggestion produces a scheduled reminder for the Pro user.
        Suggestion::where('user_id', $user->id)->first()->update(['status' => 'accepted']);

        Artisan::call('afterthought:run-rules');

        $this->assertGreaterThan(0, Reminder::where('user_id', $user->id)->count());
    }

    public function test_reminders_past_their_due_time_are_marked_overdue_by_the_scheduled_run(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'pro_overdue_user']);
        DemoData::seed($user);
        \App\Models\Profile::where('user_id', $user->id)->update(['plan' => 'pro', 'import_limit' => null]);

        Reminder::create([
            'user_id' => $user->id,
            'due_at' => now()->subHour(),
            'message' => 'Chase the overdue invoice',
            'status' => 'scheduled',
        ]);

        Artisan::call('afterthought:run-rules');

        $this->assertSame('overdue', Reminder::where('user_id', $user->id)->first()->status);
    }
}
