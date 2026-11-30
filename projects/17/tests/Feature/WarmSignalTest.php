<?php

namespace Tests\Feature;

use App\Models\AssistantResponse;
use App\Models\Audit;
use App\Models\AuditEvent;
use App\Models\Detail;
use App\Models\Export;
use App\Models\ForgetEvent;
use App\Models\PilotStatus;
use App\Models\PlanGrant;
use App\Models\Rule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

/**
 * WarmSignal — the real user journey from projects/17/PRD.md:
 * visitor → sign in → create audit → add sample task → Ask me /
 * Why did you use this? / Forget this → report → CSV export, gated by plan.
 */
class WarmSignalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $handle = 'dana'): User
    {
        return User::create([
            'name' => ucfirst($handle),
            'email' => $handle.'@example.com',
            'workos_id' => 'user_'.$handle,
        ]);
    }

    private function actingUserAudit(User $user, string $name = 'Team audit'): Audit
    {
        $this->actingAs($user)->post('/audits', ['name' => $name]);

        return Audit::where('user_id', $user->id)->first();
    }

    public function test_landing_page_shows_the_thesis_and_the_seeded_sample_audit(): void
    {
        (new \Database\Seeders\WarmSignalSeeder)->run();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('WarmSignal');
        $response->assertSee('Sample audit — Clarity Assistant pilot');
        $response->assertSee('vegetarian');
        $this->assertSame(1, Audit::where('status', 'public')->count());
        $this->assertSame(1, Rule::count());
        $this->assertSame(2, AssistantResponse::count());
        $this->assertSame(1, ForgetEvent::count());
    }

    public function test_visitors_cannot_create_or_touch_an_audit(): void
    {
        $this->post('/audits', ['name' => 'Attempted by a visitor'])->assertRedirect('/login');
        $this->assertEquals(0, Audit::count());

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_starting_an_audit_creates_the_sample_rule_from_the_prd(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->post('/audits', ['name' => 'Team audit'])
            ->assertRedirect();

        $audit = Audit::first();
        $rule = $audit->rules()->first();

        $this->assertSame('Team audit', $audit->name);
        $this->assertSame('active', $audit->status);
        $this->assertSame('vegetarian', $rule->keyword);
        $this->assertSame('vegetarian', $rule->detail);
        $this->assertSame(1, Detail::count());
        $this->assertTrue(Detail::first()->active);
    }

    public function test_ask_me_uses_the_detail_only_when_the_task_contains_the_keyword(): void
    {
        $user = $this->user();
        $audit = $this->actingUserAudit($user);

        // The PRD sample task has no keyword, so nothing personal is used.
        $this->actingAs($user)->post('/audits/'.$audit->id.'/tasks', ['task_text' => 'Plan a dinner for 4 people.']);
        $this->actingAs($user)->post('/audits/'.$audit->id.'/ask');

        $reply = AssistantResponse::where('action', 'ask')->first()->reply;
        $this->assertSame('No personal detail applies to this task, so nothing personal was used.', $reply);

        // A task that does contain the keyword uses the detail.
        $this->actingAs($user)->post('/audits/'.$audit->id.'/tasks', ['task_text' => 'Plan a vegetarian dinner for 4 people.']);
        $this->actingAs($user)->post('/audits/'.$audit->id.'/ask');

        $reply = AssistantResponse::where('action', 'ask')->latest('id')->first()->reply;
        $this->assertSame('I can suggest vegetarian dinner ideas.', $reply);

        $this->assertSame(2, AuditEvent::where('event_type', 'task_added')->count());
    }

    public function test_why_returns_the_stored_rule_trace(): void
    {
        $user = $this->user();
        $audit = $this->actingUserAudit($user);
        $this->actingAs($user)->post('/audits/'.$audit->id.'/tasks', ['task_text' => 'Plan a vegetarian dinner']);
        $this->actingAs($user)->post('/audits/'.$audit->id.'/why')->assertRedirect();

        $response = AssistantResponse::where('action', 'why')->first();

        $this->assertSame('I used "vegetarian" because the sample task contains the keyword "vegetarian".', $response->reply);
        $this->assertSame(1, AssistantResponse::where('action', 'why')->count());

        $preview = $this->actingAs($user)->get('/audits/'.$audit->id.'/preview');
        $preview->assertOk();
        $preview->assertSee('Ask me');
        $preview->assertSee('Why did you use this?');
        $preview->assertSee('Forget “vegetarian”');
    }

    public function test_forget_this_removes_the_detail_and_stops_future_personal_replies(): void
    {
        $user = $this->user();
        $audit = $this->actingUserAudit($user);
        $this->actingAs($user)->post('/audits/'.$audit->id.'/tasks', ['task_text' => 'Plan a vegetarian dinner']);
        $this->actingAs($user)->post('/audits/'.$audit->id.'/ask');

        $detail = Detail::first();
        $this->actingAs($user)->post('/audits/'.$audit->id.'/forget', ['detail_id' => $detail->id])->assertRedirect();

        $this->assertFalse(Detail::find($detail->id)->active);
        $this->assertSame(1, ForgetEvent::count());

        // The rule and the task are still there — removal is not deletion.
        $this->assertSame(1, Rule::count());
        $this->assertSame(1, \App\Models\SampleTask::count());

        // Ask again: the forgotten detail must not come back.
        $this->actingAs($user)->post('/audits/'.$audit->id.'/ask');
        $lastAsk = AssistantResponse::where('action', 'ask')->latest('id')->first();
        $this->assertSame('No personal detail applies to this task, so nothing personal was used.', $lastAsk->reply);
        $this->assertStringNotContainsString('vegetarian', strtolower($lastAsk->reply));
    }

    public function test_an_audit_is_private_to_its_owner(): void
    {
        $owner = $this->user('owner');
        $audit = $this->actingUserAudit($owner);

        $this->actingAs($this->user('stranger'))->get('/audits/'.$audit->id)->assertNotFound();
    }

    public function test_free_plan_gets_one_audit_no_custom_rule_and_no_export(): void
    {
        $user = $this->user();
        $audit = $this->actingUserAudit($user, 'First audit');

        $this->actingAs($user)
            ->post('/audits', ['name' => 'Second audit'])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->assertSame(1, Audit::count());

        $this->actingAs($user)
            ->post('/audits/'.$audit->id.'/rules', [
                'keyword' => 'late',
                'detail' => 'deadline history',
                'reply_ask' => 'I used your deadline history because your task mentioned late.',
                'reply_why' => 'Rule: the task contained "late".',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, Rule::count());

        $this->actingAs($user)->get('/audits/'.$audit->id.'/report.csv')
            ->assertRedirect('/audits/'.$audit->id.'/report')
            ->assertSessionHas('error');
        $this->assertSame(0, Export::count());

        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee('The Free plan includes one audit');
        $dashboard->assertSee('Upgrade plan');
    }

    public function test_pilot_payment_grants_access_and_unlocks_rules_and_csv(): void
    {
        $user = $this->user();
        $audit = $this->actingUserAudit($user, 'Clarity Assistant pilot');
        $this->actingAs($user)->post('/audits/'.$audit->id.'/tasks', ['task_text' => 'Plan a vegetarian dinner and fix the late report']);

        $this->actingAs($user)->post('/audits/'.$audit->id.'/pilot', [
            'buyer_name' => 'Clarity Assistant',
            'status' => 'paid',
            'paid_amount' => 374.50,
        ])->assertRedirect();

        $this->assertSame('paid', PilotStatus::first()->status);
        $this->assertSame('pilot', $user->fresh()->plan());
        $this->assertSame('Audit Pilot', $user->fresh()->planLabel());

        $this->actingAs($user)
            ->post('/audits/'.$audit->id.'/rules', [
                'keyword' => 'late',
                'detail' => 'deadline history',
                'reply_ask' => 'I used your deadline history because your task mentioned late.',
                'reply_why' => 'Rule: the task contained "late".',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(2, Rule::count());

        $this->actingAs($user)->post('/audits/'.$audit->id.'/ask')->assertRedirect();

        $csv = $this->actingAs($user)->get('/audits/'.$audit->id.'/report.csv');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', $csv->headers->get('content-type'));

        $rows = array_filter(explode("\n", trim($csv->getContent())));
        $this->assertSame('audit,task,action,keyword,detail,detail_state,reply,occurred_at', $rows[0]);
        $this->assertCount(2, $rows); // header + the Ask response
        $this->assertStringContainsString('vegetarian', $csv->getContent());
        $this->assertSame(1, Export::count());
    }

    public function test_report_and_history_show_what_was_used_why_and_what_was_removed(): void
    {
        $user = $this->user();
        $audit = $this->actingUserAudit($user);
        $this->actingAs($user)->post('/audits/'.$audit->id.'/tasks', ['task_text' => 'Plan a vegetarian dinner']);
        $this->actingAs($user)->post('/audits/'.$audit->id.'/ask');
        $this->actingAs($user)->post('/audits/'.$audit->id.'/why');
        $this->actingAs($user)->post('/audits/'.$audit->id.'/forget', ['detail_id' => Detail::first()->id]);

        $report = $this->actingAs($user)->get('/audits/'.$audit->id.'/report');
        $report->assertOk();
        $report->assertSee('Which detail was used, and why');
        $report->assertSee('removed by the user');
        $report->assertSee('Response history');
        $report->assertSee('Download the audit');

        $history = $this->actingAs($user)->get('/audits/'.$audit->id.'/history');
        $history->assertOk();
        $history->assertSee('Sample task added: "Plan a vegetarian dinner"');
        $history->assertSee('Removed "vegetarian" from this audit.');

        $ledger = $this->actingAs($user)->get('/audits/'.$audit->id.'/details');
        $ledger->assertOk();
        $ledger->assertSee('Detail ledger');
        $ledger->assertSee('removed');
    }

    public function test_pilot_status_page_shows_the_buyer_and_the_pending_state(): void
    {
        $user = $this->user();
        $audit = $this->actingUserAudit($user);

        $pilot = $this->actingAs($user)->get('/audits/'.$audit->id.'/pilot');
        $pilot->assertOk();
        $pilot->assertSee('Clarity Assistant');
        $pilot->assertSee('Pending');
    }

    public function test_stripe_webhooks_grant_and_revoke_plan_access(): void
    {
        $user = $this->user('buyer');
        // Cashier owns stripe_id; it is not mass assignable.
        $user->stripe_id = 'cus_123';
        $user->save();

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['customer' => 'cus_123', 'metadata' => ['plan' => 'pilot']]],
        ]));
        $this->assertSame('pilot', $user->fresh()->plan());

        event(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'customer' => 'cus_123',
                'id' => 'sub_123',
                'status' => 'active',
                'current_period_end' => time() + 3600,
            ]],
        ]));
        $this->assertSame('team', $user->fresh()->plan());
        $this->assertTrue($user->fresh()->canCreateAudit());

        event(new WebhookReceived([
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['customer' => 'cus_123', 'id' => 'sub_123', 'status' => 'canceled']],
        ]));
        $this->assertSame('pilot', $user->fresh()->plan());

        event(new WebhookReceived([
            'type' => 'invoice.refunded',
            'data' => ['object' => ['customer' => 'cus_123']],
        ]));
        $this->assertSame('free', $user->fresh()->plan());
        $this->assertFalse(PlanGrant::where('user_id', $user->id)->where('status', 'active')->exists());
    }

    public function test_billing_page_lists_the_plans_and_says_when_stripe_is_not_configured(): void
    {
        $response = $this->actingAs($this->user())->get('/billing');

        $response->assertOk();
        $response->assertSee('Audit Pilot');
        $response->assertSee('Team Audit');
        $response->assertSee('Stripe is not configured for this app yet');
    }

    public function test_checkout_is_blocked_with_a_clear_message_while_stripe_is_not_configured(): void
    {
        $response = $this->actingAs($this->user())
            ->post('/billing/subscribe', ['plan' => 'team']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
    }

    public function test_unknown_plan_grants_fall_back_to_free(): void
    {
        $user = $this->user();
        PlanGrant::create(['user_id' => $user->id, 'plan' => 'not-a-plan', 'status' => 'active']);

        $this->assertSame('free', $user->fresh()->plan());
    }
}
