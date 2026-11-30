<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\Rule;
use App\Models\RuleRun;
use App\Models\Suggestion;
use App\Models\User;
use App\Services\RuleEngine;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuleEngineTest extends TestCase
{
    use RefreshDatabase;

    private function userWithSeedData(): User
    {
        $user = User::factory()->create(['workos_user_id' => 'rules_user']);

        DemoData::seed($user);

        return $user;
    }

    public function test_the_rules_scan_stored_rows_and_create_suggestions_without_any_prompt(): void
    {
        $user = $this->userWithSeedData();

        $created = (new RuleEngine())->run($user);

        $this->assertGreaterThan(0, $created);

        $overdue = Suggestion::where('user_id', $user->id)
            ->where('signal', 'invoice_overdue')
            ->first();

        $this->assertNotNull($overdue);
        $this->assertSame('Flag overdue invoice', $overdue->title);
        $this->assertSame(3, $overdue->score);
        $this->assertSame('open', $overdue->status);
        $this->assertStringContainsString('Invoice overdue', $overdue->body);

        // Every rule execution is audited in afterthought_rule_runs.
        $this->assertSame(count(Rule::where('user_id', $user->id)->get()), RuleRun::where('user_id', $user->id)->count());
        $this->assertSame('completed', RuleRun::where('user_id', $user->id)->first()->status);
    }

    public function test_running_the_rules_twice_does_not_duplicate_suggestions(): void
    {
        $user = $this->userWithSeedData();
        $engine = new RuleEngine();

        $first = $engine->run($user);
        $second = $engine->run($user);

        $this->assertSame(0, $second);
        $this->assertSame(Suggestion::where('user_id', $user->id)->count(), $first);
    }

    public function test_a_disabled_rule_produces_no_suggestions(): void
    {
        $user = $this->userWithSeedData();

        Rule::where('user_id', $user->id)->where('name', 'Invoice overdue')->update(['enabled' => false]);

        (new RuleEngine())->run($user);

        $this->assertSame(0, Suggestion::where('user_id', $user->id)->where('signal', 'invoice_overdue')->count());
    }

    public function test_the_within_hours_window_decides_which_meetings_count(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'window_user']);

        Rule::create([
            'user_id' => $user->id,
            'name' => 'Meeting within 2 hours',
            'signal' => 'meeting_within_2h',
            'score' => 2,
            'suggestion' => 'Prepare meeting brief',
            'status_after_accept' => 'Draft ready',
            'keyword_map' => ['any_of' => ['kickoff'], 'sources' => ['calendar'], 'within_hours' => 2],
        ]);

        CalendarEvent::create([
            'user_id' => $user->id,
            'title' => 'Client kickoff',
            'start_at' => now()->addHour(),
            'status' => 'confirmed',
        ]);

        CalendarEvent::create([
            'user_id' => $user->id,
            'title' => 'Kickoff next week',
            'start_at' => now()->addDays(3),
            'status' => 'confirmed',
        ]);

        $created = (new RuleEngine())->run($user);

        $this->assertSame(1, $created);
        $this->assertStringContainsString('Client kickoff', Suggestion::where('user_id', $user->id)->first()->body);
    }

    public function test_all_of_keywords_require_every_word_to_be_present(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'all_of_user']);

        Rule::create([
            'user_id' => $user->id,
            'name' => 'Reply requested',
            'signal' => 'reply_requested',
            'score' => 1,
            'suggestion' => 'Draft reply to Sarah',
            'status_after_accept' => 'Draft ready',
            'keyword_map' => ['all_of' => ['sarah', 'reply'], 'sources' => ['inbox']],
        ]);

        \App\Models\InboxMessage::create([
            'user_id' => $user->id,
            'sender' => 'Sarah Chen',
            'subject' => 'Reply needed on the Q2 deck',
            'status' => 'unread',
            'received_at' => now(),
        ]);

        \App\Models\InboxMessage::create([
            'user_id' => $user->id,
            'sender' => 'Other Sender',
            'subject' => 'Reply to a different thread',
            'status' => 'unread',
            'received_at' => now(),
        ]);

        $this->assertSame(1, (new RuleEngine())->run($user));
    }
}
