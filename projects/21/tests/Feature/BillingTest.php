<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\Artifact;
use App\Services\StripeBilling;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * The failure path a real user hits before the Stripe keys are set: checkout
 * stays off and the pages name the missing variables instead of throwing.
 */
class BillingTest extends TestCase
{
    public function test_placeholder_stripe_keys_are_not_treated_as_configured(): void
    {
        config(['services.stripe.key' => 'pk_test_replace_this', 'services.stripe.secret' => 'sk_test_replace_this']);

        $this->assertFalse((new StripeBilling)->isConfigured());

        config(['services.stripe.key' => 'pk_test_real_key', 'services.stripe.secret' => 'sk_test_real_secret']);

        $this->assertTrue((new StripeBilling)->isConfigured());
    }

    public function test_the_billing_page_says_billing_is_not_configured(): void
    {
        $this->signInUser('Free Collector');

        $response = $this->get('/billing');

        $response->assertStatus(200);
        $response->assertSee('Billing isn');  // Blade escapes the apostrophe
        $response->assertSee('set up yet');
        $response->assertSee('STRIPE_PRICE_PRO_COLLECTOR');
        $response->assertSee('Free — browse, submit, read the public score');
        $response->assertSee('Pro Collector — $150/month');
    }

    public function test_subscribing_without_stripe_keys_reports_the_missing_configuration(): void
    {
        $user = $this->signInUser('Free Collector');

        $response = $this->post('/billing/subscribe', ['plan' => 'pro_collector']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');

        $membership = Membership::where('user_id', $user->id)->firstOrFail();

        $this->assertSame(Membership::PLAN_FREE, $membership->plan);
        $this->assertSame(Membership::STATUS_FREE, $membership->status);
    }

    public function test_an_artifact_page_reports_that_checkout_is_off(): void
    {
        config(['services.stripe.secret' => '', 'services.stripe.key' => '']);

        $this->signInUser('Free Collector');

        $artifact = Artifact::where('title', 'Glenride camel mark')->firstOrFail();

        $this->get('/artifacts/'.$artifact->id)
            ->assertSee('Stripe is not configured for this app yet');

        $this->post('/artifacts/'.$artifact->id.'/buy')
            ->assertRedirect('/artifacts/'.$artifact->id)
            ->assertSessionHas('error');

        $this->assertSame(0, \App\Models\Order::count(), 'no order is created while Stripe is off');
        $this->assertSame(0, Auth::user()->orders()->count());
    }
}
