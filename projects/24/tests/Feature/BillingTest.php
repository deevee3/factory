<?php

namespace Tests\Feature;

use App\Models\User;
use Laravel\Cashier\Subscription;
use Tests\TestCase;

class BillingTest extends TestCase
{
    /**
     * Pretend Stripe is configured so the subscribe / cancel / portal
     * buttons render. Only page views are exercised here, so no request
     * ever reaches Stripe.
     */
    private function useStripe(): void
    {
        config([
            'services.stripe.key' => 'pk_test_stumble_deck',
            'services.stripe.secret' => 'sk_test_stumble_deck',
        ]);
    }

    private function user(string $id): User
    {
        return User::create([
            'workos_id' => $id,
            'email' => $id.'@example.com',
            'name' => ucfirst($id),
        ]);
    }

    public function test_the_billing_page_shows_both_plans_and_says_when_stripe_is_not_configured(): void
    {
        $this->actingAs($this->user('billing_guest_plan'));

        $response = $this->get('/billing');

        $response->assertOk();
        $response->assertSee('Free');
        $response->assertSee('$5/mo');
        $response->assertSeeHtml("Billing isn't set up yet");
        $response->assertSee('STRIPE_PRICE_PILOT');
        $response->assertSee('POST /stripe/webhook');
    }

    public function test_subscribing_without_stripe_keys_reports_the_missing_configuration_instead_of_charging(): void
    {
        $user = $this->user('billing_no_stripe');
        $this->actingAs($user);

        $response = $this->post('/billing/subscribe', ['plan' => 'pilot']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame(0, Subscription::count());
        $this->assertSame('free', $user->settings()->plan);
    }

    public function test_cancelling_without_a_subscription_is_reported_honestly(): void
    {
        $this->actingAs($this->user('billing_no_sub'));

        $response = $this->post('/billing/cancel');

        $response->assertRedirect('/billing');
        $response->assertSessionHas('status');
        $this->assertSame(0, Subscription::count());
    }

    public function test_an_active_subscription_shows_pilot_status_and_the_cancel_and_portal_buttons(): void
    {
        $user = $this->user('billing_active');
        $this->useStripe();

        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_active',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_pilot',
        ]);

        $this->actingAs($user);

        $response = $this->get('/billing');

        $response->assertOk();
        $response->assertSee('Plan: pilot');
        $response->assertSee('Stripe status: active');
        $response->assertSee('Cancel subscription');
        $response->assertSee('Manage billing');
    }

    public function test_a_cancelled_subscription_falls_back_to_free_with_a_re_subscribe_button(): void
    {
        $user = $this->user('billing_cancelled');
        $this->useStripe();

        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_cancelled',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_pilot',
            'ends_at' => now()->subDay(),
        ]);

        $this->actingAs($user);

        $response = $this->get('/billing');

        $response->assertOk();
        $response->assertSee('Plan: free');
        $response->assertSee('Stripe status: canceled');
        $response->assertSee('Re-subscribe');
    }

    public function test_a_failed_payment_shows_the_failed_state_and_keeps_pilot_locked(): void
    {
        $user = $this->user('billing_failed');
        $this->useStripe();

        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_past_due',
            'stripe_status' => 'past_due',
            'stripe_price' => 'price_test_pilot',
        ]);

        $this->actingAs($user);

        $response = $this->get('/billing');

        $response->assertOk();
        $response->assertSee('Stripe status: failed');
        $response->assertSee('The last Stripe payment failed');
        $this->assertFalse($user->isPilot());
    }

    public function test_checkout_returns_are_reported_on_the_billing_page(): void
    {
        $user = $this->user('billing_checkout');
        $this->actingAs($user);

        $this->get('/checkout/cancel')
            ->assertRedirect('/billing')
            ->assertSessionHas('status');

        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_success',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_pilot',
        ]);

        $this->get('/checkout/success')
            ->assertRedirect('/billing')
            ->assertSessionHas('status');

        $this->assertTrue($user->isPilot());
    }
}
