<?php

namespace Tests\Feature;

use App\Models\Artifact;
use App\Models\Certificate;
use App\Models\Membership;
use App\Models\Order;
use App\Services\StripeBilling;
use Laravel\Cashier\Subscription;
use Tests\Support\FakeStripeBilling;
use Tests\TestCase;

/**
 * The Stripe side with the network call replaced: order rows, membership rows
 * and the webhook handler are the app's real code, so the pending → paid →
 * certificate path and the subscription → plan path are exercised end to end.
 */
class StripeOrderTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);
    }

    private function artifact(): Artifact
    {
        return Artifact::where('title', 'Glenride camel mark')->firstOrFail();
    }

    public function test_a_membership_subscription_starts_checkout_and_marks_the_plan_pending(): void
    {
        $user = $this->signInUser('Pro Collector');

        $response = $this->post('/billing/subscribe', ['plan' => 'pro_collector']);

        $response->assertRedirect('https://checkout.stripe.test/session/fake-price_test_pro_collector');

        $membership = Membership::where('user_id', $user->id)->firstOrFail();

        $this->assertSame(Membership::PLAN_PRO, $membership->plan);
        $this->assertSame(Membership::STATUS_PENDING, $membership->status);
    }

    public function test_buying_an_artifact_creates_a_pending_order_with_the_stored_price(): void
    {
        $user = $this->signInUser('Pro Collector');
        $artifact = $this->artifact();

        $response = $this->post('/artifacts/'.$artifact->id.'/buy');

        $order = Order::where('artifact_id', $artifact->id)->firstOrFail();

        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(15000, $order->amount_cents);
        $this->assertSame($user->id, $order->buyer_id);
        $response->assertRedirect('https://checkout.stripe.test/session/fake-artifact-'.$artifact->id);

        $this->get('/orders/'.$order->id)->assertSee('Stripe payment status: pending');
    }

    public function test_the_stripe_webhook_marks_an_order_paid_and_writes_the_certificate(): void
    {
        $user = $this->signInUser('Pro Collector');
        $artifact = $this->artifact();

        $this->post('/artifacts/'.$artifact->id.'/buy');

        $order = Order::where('artifact_id', $artifact->id)->firstOrFail();

        $response = $this->json('POST', '/stripe/webhook', [
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => [
                'id' => 'pi_test_artifact_1',
                'object' => 'payment_intent',
                'amount' => 15000,
                'status' => 'succeeded',
            ]],
        ]);

        $response->assertStatus(200);

        $order->refresh();

        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame('pi_test_artifact_1', $order->stripe_payment_intent_id);
        $this->assertSame(Artifact::STATUS_SOLD, $artifact->refresh()->status);

        $certificate = Certificate::where('order_id', $order->id)->firstOrFail();

        $this->assertStringContainsString('Made by a person, on purpose, at a specific time and place.', $certificate->body);
        $this->assertStringContainsString('Artifact: Glenride camel mark', $certificate->body);
        $this->assertStringContainsString("Creator: D'Vaughn (pending confirmation)", $certificate->body);
        $this->assertStringContainsString('uneven line, ink bleed at the hump', $certificate->body);
        $this->assertStringContainsString('Human-proof score: 6 — Human-made premium', $certificate->body);
        $this->assertStringContainsString('Paid $150.00', $certificate->body);
        $this->assertStringContainsString('Certificate of human making', $certificate->title);

        $this->get('/orders/'.$order->id)
            ->assertSee('Certificate of human making')
            ->assertSee('Provenance packet');

        $this->get('/orders/'.$order->id.'/packet')
            ->assertStatus(200)
            ->assertSee('Handmark provenance packet')
            ->assertSee('Print this packet');
    }

    public function test_a_refund_updates_the_order_and_keeps_the_certificate_visible(): void
    {
        $user = $this->signInUser('Pro Collector');
        $artifact = $this->artifact();

        $this->post('/artifacts/'.$artifact->id.'/buy');
        $order = Order::where('artifact_id', $artifact->id)->firstOrFail();

        $this->json('POST', '/stripe/webhook', [
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => [
                'id' => 'pi_test_artifact_1',
                'object' => 'payment_intent',
                'amount' => 15000,
                'status' => 'succeeded',
            ]],
        ])->assertStatus(200);

        $this->json('POST', '/stripe/webhook', [
            'type' => 'refund.created',
            'data' => ['object' => [
                'id' => 're_test_glenride',
                'object' => 'refund',
                'payment_intent' => 'pi_test_artifact_1',
                'amount' => 15000,
                'status' => 'succeeded',
            ]],
        ])->assertStatus(200);

        $order->refresh();

        $this->assertSame(Order::STATUS_REFUNDED, $order->status);
        $this->assertNotNull(Certificate::where('order_id', $order->id)->first(), 'the certificate survives the refund');

        $this->get('/orders/'.$order->id)
            ->assertSee('Stripe payment status: refunded')
            ->assertSee('Certificate of human making');
    }

    public function test_a_failed_payment_leaves_the_order_failed_and_a_retry_reopens_it(): void
    {
        $user = $this->signInUser('Pro Collector');
        $artifact = $this->artifact();

        $this->post('/artifacts/'.$artifact->id.'/buy');

        $order = Order::where('artifact_id', $artifact->id)->firstOrFail();

        $this->json('POST', '/stripe/webhook', [
            'type' => 'payment_intent.payment_failed',
            'data' => ['object' => [
                'id' => 'pi_test_artifact_1',
                'object' => 'payment_intent',
                'amount' => 15000,
                'status' => 'requires_payment_method',
            ]],
        ])->assertStatus(200);

        $order->refresh();

        $this->assertSame(Order::STATUS_FAILED, $order->status);
        $this->assertNull(Certificate::where('order_id', $order->id)->first());
        $this->assertSame(Artifact::STATUS_LISTED, $artifact->refresh()->status);

        $this->post('/orders/'.$order->id.'/retry')
            ->assertRedirect('https://checkout.stripe.test/session/fake-artifact-'.$artifact->id);

        $order->refresh();

        $this->assertSame(Order::STATUS_PENDING, $order->status);
        // The fake Checkout stamps its test payment intent, exactly as the real
        // Stripe Checkout stamps a live one.
        $this->assertSame('pi_test_artifact_1', $order->stripe_payment_intent_id);

        $this->get('/orders/'.$order->id)->assertSee('Stripe payment status: pending');
    }

    public function test_only_the_buyer_can_open_an_order(): void
    {
        $buyer = $this->signInUser('Pro Collector');
        $this->post('/artifacts/'.$this->artifact()->id.'/buy');

        $order = Order::where('artifact_id', $this->artifact()->id)->firstOrFail();

        $this->signInUser('Nosy Neighbor');

        $this->get('/orders/'.$order->id)->assertStatus(403);
        $this->get('/orders/'.$order->id.'/packet')->assertStatus(403);
    }

    public function test_the_subscription_webhook_sets_the_plan_the_account_actually_has(): void
    {
        $user = $this->signInUser('Pro Collector');

        $user->update(['stripe_id' => 'cus_test_handmark']);

        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_handmark',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_pro_collector',
        ]);

        $this->json('POST', '/stripe/webhook', [
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'id' => 'sub_test_handmark',
                'object' => 'subscription',
                'customer' => 'cus_test_handmark',
                'status' => 'active',
                'items' => ['data' => [['price' => ['id' => 'price_test_pro_collector']]]],
            ]],
        ])->assertStatus(200);

        $membership = Membership::where('user_id', $user->id)->firstOrFail();

        $this->assertSame(Membership::PLAN_PRO, $membership->plan);
        $this->assertSame(Membership::STATUS_ACTIVE, $membership->status);
        $this->assertSame('sub_test_handmark', $membership->stripe_subscription_id);
        $this->assertTrue($user->refresh()->isProCollector());

        $this->get('/artifacts/'.$this->artifact()->id)
            ->assertSee('uneven line, ink bleed at the hump');

        // Cancelled: Stripe closes the subscription, the app drops the account
        // back to Free and the Pro packet is closed again.
        $this->json('POST', '/stripe/webhook', [
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => [
                'id' => 'sub_test_handmark',
                'object' => 'subscription',
                'customer' => 'cus_test_handmark',
                'status' => 'canceled',
            ]],
        ])->assertStatus(200);

        $membership->refresh();

        $this->assertSame(Membership::PLAN_FREE, $membership->plan);
        $this->assertSame(Membership::STATUS_CANCELED, $membership->status);
        $this->assertFalse($user->refresh()->isProCollector());

        $this->get('/billing')
            ->assertSee('Your membership')
            ->assertSee('Plan: Free');
        $this->get('/artifacts/'.$this->artifact()->id)
            ->assertSee('is for Pro Collector members')
            ->assertDontSee('ink bleed at the hump');
    }

    public function test_cancelling_from_the_billing_page_closes_the_paid_features(): void
    {
        $user = $this->signInUser('Pro Collector');

        Membership::updateOrCreate(
            ['user_id' => $user->id],
            ['plan' => Membership::PLAN_PRO, 'status' => Membership::STATUS_ACTIVE]
        );

        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_handmark',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_pro_collector',
        ]);

        $response = $this->post('/billing/cancel');

        $response->assertRedirect('/billing');
        $response->assertSessionHas('status');

        $membership = Membership::where('user_id', $user->id)->firstOrFail();

        $this->assertSame(Membership::PLAN_FREE, $membership->plan);
        $this->assertSame(Membership::STATUS_CANCELED, $membership->status);
    }
}
