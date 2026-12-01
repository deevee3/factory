<?php

namespace Tests\Feature;

use App\Models\PlanState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Feature\Concerns\SignalTeardownUser;

class BillingTest extends TestCase
{
    use SignalTeardownUser;

    public function test_the_billing_page_shows_both_plans_and_the_current_one(): void
    {
        $this->actingAs($this->makeUser(true));

        $response = $this->get('/billing');

        $response->assertOk();
        $response->assertSee('Free — $0/mo');
        $response->assertSee('Pilot — $49/mo per seat');
        $response->assertSee('Unlimited targets, checks every 15 minutes');
        $response->assertSee('Subscribe');
        $response->assertSee('Invoice history');
    }

    public function test_subscribe_is_blocked_with_placeholder_stripe_keys_and_says_what_to_set(): void
    {
        config([
            'services.stripe.key' => 'replace_with_your_stripe_publishable_key',
            'services.stripe.secret' => 'replace_with_your_stripe_secret_key',
        ]);

        $user = $this->makeUser();
        $this->actingAs($user);

        $response = $this->post('/billing/subscribe');

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('STRIPE_KEY', session('error'));
        $this->assertStringContainsString('STRIPE_PRICE_PILOT', session('error'));
        $this->assertSame('Free', $user->plan()->plan);
    }

    public function test_subscribe_is_blocked_when_the_pilot_price_id_is_missing(): void
    {
        config([
            'services.stripe.key' => 'pk_test_shared_stripe_key',
            'services.stripe.secret' => 'sk_test_shared_stripe_secret',
            'services.stripe.price_pilot' => 'replace_with_your_pilot_price_id',
        ]);

        $this->actingAs($this->makeUser());

        $response = $this->post('/billing/subscribe');

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('STRIPE_PRICE_PILOT is not set', session('error'));
    }

    public function test_cancel_without_a_subscription_reports_it(): void
    {
        $this->actingAs($this->makeUser());

        $response = $this->post('/billing/cancel');

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('no active subscription to cancel', session('error'));
    }

    public function test_the_billing_portal_needs_a_stripe_customer_first(): void
    {
        config([
            'services.stripe.key' => 'pk_test_shared_stripe_key',
            'services.stripe.secret' => 'sk_test_shared_stripe_secret',
        ]);

        $this->actingAs($this->makeUser(true));

        $response = $this->post('/billing/portal');

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('no Stripe customer for this account yet', session('error'));
    }

    public function test_checking_out_exits_back_to_billing_with_the_plan_recorded(): void
    {
        $user = $this->makeUser(true);
        $this->actingAs($user);

        $response = $this->get('/checkout/cancel');

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('Checkout cancelled', session('status'));
        $this->assertSame('Free', PlanState::where('user_id', $user->id)->first()->plan);
    }
}
