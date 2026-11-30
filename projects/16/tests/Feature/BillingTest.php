<?php

namespace Tests\Feature;

use App\Models\BillingEvent;
use App\Models\Trip;
use App\Models\User;
use App\Services\StripeBilling;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

class BillingTest extends TestCase
{
    protected function fisherman(): User
    {
        $user = User::factory()->create(['workos_id' => 'buyer_'.uniqid()]);

        $user->stripe_id = 'cus_'.substr(md5(uniqid()), 0, 12);
        $user->save();

        Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-06-14',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 18,
            'market_price' => 13,
        ]);

        return $user;
    }

    protected function subscriptionPayload(User $user, string $type, string $status, ?int $periodEnd, string $priceId = 'price_monthly_5'): array
    {
        return [
            'id' => 'evt_'.substr(md5(uniqid()), 0, 10),
            'type' => $type,
            'data' => [
                'object' => [
                    'customer' => $user->stripe_id,
                    'status' => $status,
                    'current_period_end' => $periodEnd,
                    'items' => [
                        'data' => [
                            ['price' => ['id' => $priceId, 'unit_amount' => 500]],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_placeholder_stripe_keys_keep_checkout_off_with_a_clear_message(): void
    {
        $user = $this->fisherman();

        $billing = new StripeBilling();
        $this->assertFalse($billing->isConfigured());

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'monthly']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertStringContainsString("Billing isn't set up yet", session('error'));

        $this->actingAs($user)->get('/billing')
            ->assertOk()
            ->assertSee('Billing is not configured yet');

        $this->assertSame(0, BillingEvent::count());
    }

    public function test_an_active_stripe_subscription_unlocks_paid_features_immediately(): void
    {
        $user = $this->fisherman();

        event(new WebhookReceived($this->subscriptionPayload(
            $user,
            'customer.subscription.created',
            'active',
            now()->addDays(30)->timestamp,
        )));

        $user->refresh();

        $this->assertSame('paid', $user->profile->plan_status);
        $this->assertTrue($user->isPaid());

        $event = BillingEvent::where('user_id', $user->id)->first();
        $this->assertSame('monthly', $event->plan);
        $this->assertSame('active', $event->status);
        $this->assertSame(5.0, $event->amount);

        // Paid features are live right away: the season CSV downloads.
        $this->actingAs($user)->get('/export/csv')->assertOk();
    }

    public function test_the_season_price_is_recorded_as_the_season_plan(): void
    {
        config(['services.stripe.price_season' => 'price_season_49']);

        $user = $this->fisherman();

        event(new WebhookReceived($this->subscriptionPayload(
            $user,
            'customer.subscription.created',
            'active',
            now()->addDays(120)->timestamp,
            'price_season_49',
        )));

        $this->assertSame('season', BillingEvent::where('user_id', $user->id)->first()->plan);
    }

    public function test_a_cancelled_subscription_keeps_the_data_and_paid_features_until_the_period_ends(): void
    {
        $user = $this->fisherman();

        event(new WebhookReceived($this->subscriptionPayload(
            $user,
            'customer.subscription.updated',
            'canceled',
            now()->addDays(10)->timestamp,
        )));

        $user->refresh();

        $this->assertSame('grace', $user->profile->plan_status);
        $this->assertTrue($user->isPaid(), 'Paid features stay until the billing period ends.');
        $this->assertSame(1, Trip::where('user_id', $user->id)->count(), 'The trips are not deleted.');

        // Once the recorded billing period is over, paid features switch off.
        $event = BillingEvent::where('user_id', $user->id)->first();
        $event->next_charge_at = now()->subDay();
        $event->save();

        $this->assertFalse($user->refresh()->isPaid());
        $this->actingAs($user)->get('/export/csv')->assertRedirect('/export');
    }

    public function test_a_failed_payment_graces_for_seven_days_and_then_disables_paid_features(): void
    {
        $user = $this->fisherman();

        event(new WebhookReceived([
            'id' => 'evt_failed_1',
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'customer' => $user->stripe_id,
                    'status' => 'past_due',
                    'amount' => 500,
                ],
            ],
        ]));

        $user->refresh();

        $this->assertSame('grace', $user->profile->plan_status);
        $this->assertTrue($user->isPaid(), 'The 7-day grace period has not run out.');

        $this->actingAs($user)->get('/billing')->assertOk()->assertSee('Plan status: <strong>grace</strong>', false);

        // Move the failure back past the 7-day grace window.
        $event = BillingEvent::where('user_id', $user->id)->first();
        $event->created_at = now()->subDays(8);
        $event->save();

        $this->assertFalse($user->refresh()->isPaid());
        $this->actingAs($user)->get('/export/csv')->assertRedirect('/export');
    }

    public function test_a_webhook_for_a_customer_the_app_does_not_know_is_ignored(): void
    {
        event(new WebhookReceived([
            'id' => 'evt_unknown',
            'type' => 'customer.subscription.created',
            'data' => ['object' => ['customer' => 'cus_not_in_the_app', 'status' => 'active']],
        ]));

        $this->assertSame(0, BillingEvent::count());
    }

    public function test_cancelling_without_a_subscription_reports_the_problem(): void
    {
        $user = $this->fisherman();

        $response = $this->actingAs($user)->post('/billing/cancel');

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error', 'There is no subscription to cancel.');
    }

    public function test_the_billing_page_shows_the_plans_and_the_billing_history(): void
    {
        $user = $this->fisherman();

        event(new WebhookReceived($this->subscriptionPayload(
            $user,
            'customer.subscription.created',
            'active',
            now()->addDays(30)->timestamp,
        )));

        $this->actingAs($user)->get('/billing')
            ->assertOk()
            ->assertSee('$5/mo')
            ->assertSee('$49/season')
            ->assertSee('Billing history')
            ->assertSee('customer.subscription.created')
            ->assertSee('active');
    }
}
