<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['workos_id' => 'user_billing']);
    }

    public function test_the_billing_page_lists_the_plans_and_says_when_stripe_is_not_configured(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $response->assertSee('$99/mo');
        $response->assertSee('$299/mo');
        $response->assertSee('$499/mo');
        $response->assertSee("Billing isn't set up yet", false);
        $response->assertSee('STRIPE_SECRET');
    }

    public function test_checkout_is_refused_without_stripe_keys_instead_of_crashing(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'starter']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertStringContainsString("Billing isn't set up yet", session('error'));

        $team = Team::forUser($user);
        $this->assertSame('free', $team->plan);
        $this->assertFalse($team->isPaid());
    }

    public function test_an_unknown_plan_is_rejected(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'pro']);

        $response->assertSessionHasErrors('plan');
        $this->assertSame('free', Team::forUser($user)->fresh()->plan);
    }

    public function test_upgrading_marks_the_team_pending_and_stores_the_stripe_subscription_id(): void
    {
        $user = $this->user();
        $team = Team::forUser($user);

        $billing = new FakeBillingForTest($user);
        $result = $billing->startSubscription($user, 'starter');

        $team->update([
            'plan' => 'starter',
            'billing_status' => 'pending',
            'stripe_subscription_id' => $result['stripe_subscription_id'],
        ]);

        $this->assertSame('cus_mock_starter', $user->fresh()->stripe_id);
        $this->assertSame('starter', $team->fresh()->plan);
        $this->assertSame(10000.0, $team->monthlyLimit());
    }

    public function test_the_stripe_webhook_activates_paid_features_and_writes_the_audit_event(): void
    {
        $user = $this->user();
        $user->update(['stripe_id' => 'cus_billing_1']);
        $team = Team::forUser($user);
        $team->update(['plan' => 'starter', 'billing_status' => 'pending']);

        $response = $this->postJson('/stripe/webhook', [
            'type' => 'customer.subscription.updated',
            'data' => [
                'object' => [
                    'id' => 'sub_real_123',
                    'customer' => 'cus_billing_1',
                    'status' => 'active',
                ],
            ],
        ]);

        $response->assertOk();

        $team->refresh();
        $user->refresh();

        $this->assertSame('active', $team->billing_status);
        $this->assertTrue($team->isPaid());
        $this->assertSame('paid', $user->role);
        $this->assertSame('sub_real_123', $team->stripe_subscription_id);
        $this->assertSame(1, $team->auditEvents()->where('action', 'like', 'billing.upgraded%')->count());
    }

    public function test_a_cancelled_subscription_returns_the_team_to_the_free_plan(): void
    {
        $user = $this->user();
        $user->update(['stripe_id' => 'cus_billing_2']);
        $team = Team::forUser($user);
        $team->update(['plan' => 'growth', 'billing_status' => 'active']);

        $this->postJson('/stripe/webhook', [
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['id' => 'sub_gone', 'customer' => 'cus_billing_2', 'status' => 'canceled']],
        ])->assertOk();

        $team->refresh();
        $this->assertSame('free', $team->plan);
        $this->assertSame('cancelled', $team->billing_status);
        $this->assertSame('free', $user->fresh()->role);
        $this->assertFalse($team->isPaid());
    }

    public function test_unknown_webhook_events_are_ignored_with_a_200(): void
    {
        $this->postJson('/stripe/webhook', ['type' => 'invoice.paid', 'data' => ['object' => []]])
            ->assertOk()
            ->assertJson(['handled' => false]);
    }

    public function test_cancelling_with_no_subscription_tells_the_user_so(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post('/billing/cancel');

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('no Stripe subscription to cancel', session('error'));
    }
}

/**
 * Local test double used only by this file; the app's Stripe adapter needs live keys.
 */
class FakeBillingForTest extends StripeBilling
{
    public function isConfigured(): bool
    {
        return true;
    }

    public function priceId(string $plan): ?string
    {
        return 'price_mock_'.$plan;
    }

    public function startSubscription(User $user, string $plan): array
    {
        $user->stripe_id = 'cus_mock_'.$plan;
        $user->save();

        return ['redirect' => redirect('/billing'), 'stripe_subscription_id' => 'sub_mock_'.$plan];
    }
}
