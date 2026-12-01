<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Team;
use App\Models\User;
use App\Services\Billing;
use App\Services\UndoRules;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * Billing is Stripe (Cashier). The app's own handling is the webhook listener:
 * a subscription created makes the team paid, a cancelled or expired
 * subscription returns it to the free demo plan, and a failed payment does not
 * delete the audit history.
 */
class BillingTest extends TestCase
{
    use RefreshDatabase;

    private function teamWithOwner(string $plan = 'free_demo'): Team
    {
        $this->seed(DatabaseSeeder::class);

        $team = Team::where('name', 'AcmeOps')->firstOrFail();
        $team->update(['plan' => $plan]);

        $user = User::create(['workos_id' => 'user_billing', 'email' => 'billing@example.com', 'name' => 'Billing']);
        Member::create(['workos_user_id' => $user->id, 'email' => 'billing@example.com', 'team_id' => $team->id, 'role' => 'owner']);
        $this->actingAs($user);

        return $team;
    }

    public function test_billing_page_shows_plan_and_the_pilot_price(): void
    {
        $team = $this->teamWithOwner();

        $response = $this->get('/billing');

        $response->assertStatus(200);
        $response->assertSee('Team pilot — $99/mo');
        $response->assertSee('Billing history');
        $this->assertSame('free_demo', $team->plan);
    }

    public function test_checkout_is_refused_with_a_clear_message_when_stripe_is_not_configured(): void
    {
        $this->teamWithOwner();

        config(['services.stripe.secret' => null]);

        $response = $this->post('/billing/subscribe');

        $response->assertRedirect();
        $this->assertSame(
            'Billing is not configured yet. Set STRIPE_SECRET and STRIPE_PRICE_PILOT in .env, then try checkout again.',
            session('error'),
        );
    }

    public function test_a_subscription_created_webhook_makes_the_team_paid(): void
    {
        $team = $this->teamWithOwner();
        // Cashier creates the Stripe customer at checkout; the webhook then
        // identifies the team through that customer id.
        $team->update(['stripe_customer_id' => 'cus_pilot_123']);

        app(Billing::class)->handleWebhook([
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'id' => 'sub_pilot_123',
                    'customer' => 'cus_pilot_123',
                    'status' => 'active',
                    'price' => ['id' => 'price_pilot_99', 'product' => 'prod_undo_ledger_pilot'],
                ],
            ],
        ]);

        $team->refresh();

        $this->assertTrue($team->isPaid());
        $this->assertSame('paid_pilot', $team->plan);
        $this->assertSame('active', $team->billingPlans()->where('plan_name', 'Team pilot')->firstOrFail()->status);
        $this->assertSame('billing.plan_changed', $team->auditEvents()->where('event_type', 'billing.plan_changed')->firstOrFail()->event_type);
    }

    public function test_a_cancelled_subscription_returns_the_team_to_the_free_demo_plan_and_keeps_history(): void
    {
        $team = $this->teamWithOwner('paid_pilot');
        $team->update(['stripe_customer_id' => 'cus_pilot_123']);
        $before = $team->auditEvents()->count();

        app(Billing::class)->handleWebhook([
            'type' => 'customer.subscription.deleted',
            'data' => [
                'object' => [
                    'id' => 'sub_pilot_123',
                    'customer' => 'cus_pilot_123',
                    'status' => 'canceled',
                ],
            ],
        ]);

        $team->refresh();

        $this->assertFalse($team->isPaid());
        $this->assertSame('free_demo', $team->plan);
        $this->assertSame('cancelled', $team->billingPlans()->where('plan_name', 'Team pilot')->firstOrFail()->status);
        $this->assertGreaterThan($before, $team->auditEvents()->count());
    }

    public function test_paid_features_are_available_to_a_paid_team_only(): void
    {
        $team = $this->teamWithOwner('free_demo');

        $this->post('/settings/overrides', [
            'action_type' => 'schedule_meeting',
            'reversible' => 'no',
            'undo_behavior' => 'Team policy: calendar events cannot be undone.',
        ])->assertRedirect();

        $this->assertSame(0, $team->ruleOverrides()->count());

        $team->update(['plan' => 'paid_pilot']);

        $this->post('/settings/overrides', [
            'action_type' => 'schedule_meeting',
            'reversible' => 'no',
            'undo_behavior' => 'Team policy: calendar events cannot be undone.',
        ])->assertRedirect();

        $this->assertSame(1, $team->ruleOverrides()->count());
    }

    public function test_settings_page_renders_account_team_and_rule_sections(): void
    {
        $this->teamWithOwner('paid_pilot');

        $page = $this->get('/settings')->assertStatus(200)->getContent();

        $this->assertStringContainsString('Undo rule overrides for AcmeOps', $page);
        $this->assertStringContainsString('Shipped rules', $page);
    }

    public function test_settings_api_updates_the_team_name_for_the_owner_only(): void
    {
        $team = $this->teamWithOwner('paid_pilot');

        $this->put('/undo-ledger/settings', ['team_name' => 'AcmeOps Ltd'])->assertStatus(200);
        $this->assertSame('AcmeOps Ltd', $team->refresh()->name);

        $member = User::create(['workos_id' => 'user_member', 'email' => 'member@example.com', 'name' => 'Member']);
        Member::create(['workos_user_id' => $member->id, 'email' => 'member@example.com', 'team_id' => $team->id, 'role' => 'member']);

        $response = $this->actingAs($member)->put('/undo-ledger/settings', ['team_name' => 'Hacked name']);

        $response->assertStatus(403);
        $this->assertSame('AcmeOps Ltd', $team->refresh()->name);
    }

    public function test_a_team_override_changes_undo_behaviour_for_that_team(): void
    {
        $team = $this->teamWithOwner('paid_pilot');

        \App\Models\RuleOverride::create([
            'team_id' => $team->id,
            'action_type' => 'schedule_meeting',
            'reversible' => false,
            'undo_behavior' => 'Team policy: calendar events are final.',
            'created_by' => null,
        ]);

        $action = \App\Models\Action::create([
            'team_id' => $team->id,
            'action_type' => 'schedule_meeting',
            'intent' => 'Add team sync',
            'target' => 'Team calendar',
            'expected_effect' => 'Add event',
            'status' => 'executed',
            'reversible' => false,
            'undo_reason' => 'Team policy: calendar events are final.',
        ]);

        $this->post('/undo-ledger/actions/'.$action->id.'/undo')->assertRedirect();

        $action->refresh();
        $this->assertSame('executed', $action->status);
        $this->assertSame('action.undo_blocked', $action->auditEvents->last()->event_type);

        // The override only applies to this team; the shipped rule still applies elsewhere.
        $rules = app(UndoRules::class);
        $this->assertFalse($rules->resolveRule('schedule_meeting', $team)['reversible']);
        $this->assertTrue($rules->resolveRule('schedule_meeting', Team::create(['name' => 'Other Team', 'plan' => 'paid_pilot']))['reversible']);
    }
}
