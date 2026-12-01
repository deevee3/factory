<?php

namespace Tests\Feature;

use App\Models\AppSubscription;
use App\Models\Item;
use App\Models\User;
use App\Models\UserItem;
use App\Services\StripeBilling;
use Tests\Support\FakeStripeBilling;
use Tests\TestCase;

class BillingTest extends TestCase
{
    public function test_the_billing_page_shows_free_and_pilot_and_keeps_checkout_off_without_keys(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $response->assertSee('Pilot');
        $response->assertSee('$9/mo');
        $response->assertSee('Billing isn');
        $response->assertSee('STRIPE_PRICE_PILOT');
    }

    public function test_subscribe_does_nothing_when_stripe_is_not_configured(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);

        $response = $this->actingAs($user)->post('/billing/subscribe');

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame(0, AppSubscription::count());
        $this->assertSame('free', User::first()->plan_status);
    }

    public function test_subscribe_creates_a_pending_app_subscription_and_sends_the_user_to_stripe(): void
    {
        $this->bindFakeStripe();

        $user = User::factory()->create(['workos_user_id' => 'maya']);

        $response = $this->actingAs($user)->post('/billing/subscribe');

        $response->assertRedirect('https://checkout.stripe.com/mock/pilot');

        $subscription = AppSubscription::first();
        $this->assertNotNull($subscription);
        $this->assertSame('pilot', $subscription->plan);
        $this->assertSame('pending', $subscription->status);
        $this->assertSame('sub_mock_pilot', $subscription->stripe_subscription_id);
        $this->assertSame('cus_mock_pilot', $subscription->stripe_customer_id);
        $this->assertSame(900, $subscription->price_cents);
        $this->assertSame('free', User::first()->plan_status);
    }

    public function test_the_cashier_webhook_activates_the_subscription_and_unlocks_paid_features(): void
    {
        $this->bindFakeStripe();

        $user = User::factory()->create(['workos_user_id' => 'maya']);

        $this->actingAs($user)->post('/billing/subscribe');

        event(new \Laravel\Cashier\Events\WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'id' => 'sub_mock_pilot',
                    'customer' => 'cus_mock_pilot',
                    'status' => 'active',
                    'plan' => ['id' => 'price_mock_pilot_9'],
                ],
            ],
        ]));

        $subscription = AppSubscription::first();
        $this->assertSame('active', $subscription->status);
        $this->assertNotNull($subscription->started_at);
        $this->assertSame('paid', User::first()->plan_status);

        // Paid unlocks the full item database and export.
        $this->actingAs(User::first())->get('/items?q=yogurt')->assertOk()->assertSee('Flavored yogurt');
        $this->actingAs(User::first())->get('/settings/export')->assertOk();
    }

    public function test_cancel_returns_the_account_to_free_and_keeps_the_data_for_review(): void
    {
        $this->bindFakeStripe();

        $user = User::factory()->create(['workos_user_id' => 'maya']);
        $item = Item::where('name', 'Soda')->first();

        $this->actingAs($user)->post('/items/'.$item->id.'/save');
        $this->actingAs($user)->post('/billing/subscribe');

        event(new \Laravel\Cashier\Events\WebhookReceived([
            'type' => 'customer.subscription.updated',
            'data' => [
                'object' => [
                    'id' => 'sub_mock_pilot',
                    'customer' => 'cus_mock_pilot',
                    'status' => 'active',
                    'plan' => ['id' => 'price_mock_pilot_9'],
                ],
            ],
        ]));

        $response = $this->actingAs(User::first())->post('/billing/cancel');

        $response->assertRedirect('/billing');
        $response->assertSessionHas('status');

        $subscription = AppSubscription::first();
        $this->assertSame('cancelled', $subscription->status);
        $this->assertNotNull($subscription->ended_at);
        $this->assertSame('free', User::first()->plan_status);
        $this->assertSame(1, UserItem::count());

        // Free again: the full database is hidden.
        $this->actingAs(User::first())->get('/items?q=yogurt')->assertOk()->assertDontSee('Flavored yogurt');
    }

    public function test_checkout_landing_pages_report_the_outcome(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);

        $this->actingAs($user)->get('/checkout/success')->assertRedirect('/billing')->assertSessionHas('status');
        $this->actingAs($user)->get('/checkout/cancel')->assertRedirect('/billing')->assertSessionHas('status');
    }

    public function test_the_stripe_config_is_env_driven_and_the_app_price_is_the_pilot_plan(): void
    {
        $this->assertNull(config('stripe.key'), 'Stripe keys come from .env, never from the code');
        $this->assertNull(config('stripe.secret'));
        $this->assertNull(config('stripe.webhook_secret'));
        $this->assertNull(config('stripe.price_pilot'));

        config([
            'stripe.key' => 'pk_test_from_env',
            'stripe.secret' => 'sk_test_from_env',
            'stripe.price_pilot' => 'price_pilot_from_env',
        ]);

        $this->assertSame('pk_test_from_env', config('stripe.key'));
        $this->assertSame('price_pilot_from_env', config('stripe.price_pilot'));
    }

    private function bindFakeStripe(): void
    {
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);
    }
}
