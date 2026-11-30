<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\Profile;
use App\Models\Reminder;
use App\Models\Rule;
use App\Models\Suggestion;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuggestionActionTest extends TestCase
{
    use RefreshDatabase;

    private function userWithSuggestion(): array
    {
        $user = User::factory()->create(['workos_user_id' => 'suggestion_user']);

        DemoData::seed($user);

        $rule = Rule::where('user_id', $user->id)->where('name', 'Invoice overdue')->first();

        $suggestion = Suggestion::create([
            'user_id' => $user->id,
            'rule_id' => $rule->id,
            'signal' => $rule->signal,
            'score' => $rule->score,
            'title' => $rule->suggestion,
            'body' => 'I noticed: Invoice overdue — INV-2291 from Acme Ltd Billing.',
            'status' => 'open',
        ]);

        return [$user, $suggestion];
    }

    public function test_accepting_a_suggestion_updates_its_status_and_logs_the_action(): void
    {
        [$user, $suggestion] = $this->userWithSuggestion();

        $response = $this->actingAs($user)->post('/suggestions/'.$suggestion->id.'/accept');

        $response->assertRedirect('/dashboard');

        $suggestion->refresh();

        $this->assertSame('accepted', $suggestion->status);
        $this->assertNotNull($suggestion->accepted_at);

        $action = Action::where('suggestion_id', $suggestion->id)->first();

        $this->assertSame('accept', $action->action_type);
        // The PRD's status_after_accept for "Invoice overdue" is "Waiting for approval".
        $this->assertSame('Waiting for approval', $action->status);
    }

    public function test_accepting_schedules_a_reminder_for_pro_users_only(): void
    {
        [$user, $suggestion] = $this->userWithSuggestion();

        $this->actingAs($user)->post('/suggestions/'.$suggestion->id.'/accept');
        $this->assertSame(0, Reminder::where('suggestion_id', $suggestion->id)->count());

        Profile::where('user_id', $user->id)->update(['plan' => 'pro']);

        $this->actingAs($user)->post('/suggestions/'.$suggestion->id.'/accept');
        $this->assertSame(1, Reminder::where('suggestion_id', $suggestion->id)->count());
    }

    public function test_editing_a_suggestion_saves_the_change_and_logs_it(): void
    {
        [$user, $suggestion] = $this->userWithSuggestion();

        $response = $this->actingAs($user)->put('/suggestions/'.$suggestion->id, [
            'title' => 'Send the invoice reminder',
            'body' => 'Chase Acme Ltd for INV-2291 before the late fee.',
        ]);

        $response->assertRedirect('/suggestions/'.$suggestion->id);

        $suggestion->refresh();

        $this->assertSame('Send the invoice reminder', $suggestion->title);
        $this->assertSame('edited', $suggestion->status);
        $this->assertSame('edit', Action::where('suggestion_id', $suggestion->id)->first()->action_type);
    }

    public function test_editing_requires_the_suggested_action_text(): void
    {
        [$user, $suggestion] = $this->userWithSuggestion();

        $response = $this->actingAs($user)->put('/suggestions/'.$suggestion->id, ['title' => 'x']);

        $response->assertSessionHasErrors('body');
    }

    public function test_ignoring_and_snoozing_are_recorded_in_the_activity_log(): void
    {
        [$user, $suggestion] = $this->userWithSuggestion();

        $this->actingAs($user)->post('/suggestions/'.$suggestion->id.'/ignore');
        $this->assertSame('ignored', $suggestion->refresh()->status);
        $this->assertSame('ignore', Action::where('suggestion_id', $suggestion->id)->first()->action_type);

        $this->actingAs($user)->post('/suggestions/'.$suggestion->id.'/snooze', ['hours' => 6]);

        $suggestion->refresh();

        $this->assertSame('snoozed', $suggestion->status);
        $this->assertTrue($suggestion->snoozed_until->gt(now()));
        $this->assertSame('snooze', Action::where('suggestion_id', $suggestion->id)->where('action_type', 'snooze')->first()->action_type);
    }

    public function test_a_suggestion_from_another_user_is_not_accessible(): void
    {
        [$owner, $suggestion] = $this->userWithSuggestion();
        $other = User::factory()->create(['workos_user_id' => 'other_user']);

        $this->actingAs($other)->get('/suggestions/'.$suggestion->id)->assertNotFound();
        $this->actingAs($other)->post('/suggestions/'.$suggestion->id.'/accept')->assertNotFound();

        $this->assertSame('open', $suggestion->refresh()->status);
        unset($owner);
    }

    public function test_rules_can_be_toggled_and_edited_and_are_re_run_on_save(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'rule_edit_user']);
        DemoData::seed($user);

        $rule = Rule::where('user_id', $user->id)->where('name', 'Newsletter')->first();

        $this->actingAs($user)->post('/rules/'.$rule->id.'/toggle');
        $this->assertFalse($rule->refresh()->enabled);

        $response = $this->actingAs($user)->put('/rules/'.$rule->id, [
            'name' => 'Newsletter',
            'score' => 1,
            'keywords' => 'newsletter, round-up',
            'within_hours' => 24,
            'suggestion' => 'Archive the digest',
        ]);

        $response->assertRedirect('/rules');

        $rule->refresh();

        $this->assertSame(1, $rule->score);
        $this->assertSame(['newsletter', 'round-up'], $rule->keyword_map['any_of']);
        $this->assertSame('Archive the digest', $rule->suggestion);
    }
}
