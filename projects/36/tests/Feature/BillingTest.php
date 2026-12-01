<?php

namespace Tests\Feature;

use App\Models\PlanAccess;
use App\Models\StripeEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Tests\TestCase;

class BillingTest extends TestCase
{
    private function user(string $email = 'pay@example.com'): User
    {
        return User::create([
            'name' => 'Pay User',
            'email' => $email,
            'workos_id' => 'workos_'.$email,
        ]);
    }

    private function signedPayload(string $type, array $object, string $secret): array
    {
        $payload = json_encode([
            'id' => 'evt_'.substr(md5($type.json_encode($object)), 0, 12),
            'type' => $type,
            'data' => ['object' => $object],
        ]);

        // Stripe signs "timestamp.payload" and sends it as t=<ts>,v1=<hmac>.
        $timestamp = time();
        $signature = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        return [$payload, $signature];
    }

    /**
     * Send a raw webhook body, the way Stripe does: the signature lives in a
     * header and the body is the exact JSON string Stripe signed.
     */
    private function sendWebhook(string $payload, string $signature)
    {
        $request = Request::create(
            config('second_act.webhook_path'),
            'POST',
            [],
            [],
            [],
            ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
            $payload
        );

        return $this->app->handle($request);
    }

    public function test_the_billing_page_lists_the_free_full_plan_and_monthly_plans_from_config(): void
    {
        $response = $this->actingAs($this->user())->get('/billing');

        $response->assertOk();
        $response->assertSee('Free');
        $response->assertSee('$99');
        $response->assertSee('$29');
        $response->assertSee('per month');
        foreach (config('second_act.plans') as $plan) {
            $response->assertSee($plan['label']);
        }
    }

    public function test_billing_says_so_when_stripe_is_not_configured_and_does_not_crash(): void
    {
        config(['services.stripe.key' => 'pk_test_your_key_here']);
        config(['services.stripe.secret' => 'sk_test_your_secret_here']);

        $response = $this->actingAs($this->user())->post('/billing/subscribe', ['plan' => 'full_plan']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertStringContainsString(
            'Stripe is not configured yet',
            session('error')
        );
    }

    public function test_checkout_is_refused_when_the_plan_has_no_stripe_price_id(): void
    {
        config(['services.stripe.key' => 'pk_test_realkey']);
        config(['services.stripe.secret' => 'sk_test_realsecret']);
        config(['services.stripe.price_full_plan' => '']);

        $response = $this->actingAs($this->user())->post('/billing/subscribe', ['plan' => 'full_plan']);

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('No Stripe Price ID', session('error'));
    }

    public function test_a_webhook_without_a_valid_signature_is_rejected(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test_secret']);

        [$payload, $signature] = self::signedPayload('checkout.session.completed', ['mode' => 'payment'], 'whsec_wrong_secret');

        $response = self::sendWebhook($payload, $signature);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertStringContainsString('signature rejected', json_decode($response->getContent(), true)['error']);
        $this->assertSame(0, StripeEvent::count());
    }

    public function test_a_webhook_is_recorded_and_unlocks_the_full_plan_when_paid(): void
    {
        $secret = 'whsec_test_secret';
        config(['services.stripe.webhook_secret' => $secret]);
        $user = $this->user();

        [$payload, $signature] = self::signedPayload(
            'checkout.session.completed',
            ['mode' => 'payment', 'metadata' => ['user_id' => (string) $user->id, 'plan' => 'full_plan']],
            $secret
        );

        $response = self::sendWebhook($payload, $signature);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(true, json_decode($response->getContent(), true)['ok']);
        $this->assertSame(1, StripeEvent::count());
        $this->assertSame('full_plan', PlanAccess::forUser($user->id)[0]->plan_type);
        $this->assertTrue(PlanAccess::hasFullPlan($user->id));
    }

    public function test_a_failed_monthly_payment_keeps_access_for_the_grace_period_then_locks(): void
    {
        $secret = 'whsec_test_secret';
        config(['services.stripe.webhook_secret' => $secret]);
        $user = $this->user();

        PlanAccess::grant($user->id, 'monthly');
        $this->assertTrue(PlanAccess::hasMonthly($user->id));

        [$payload, $signature] = self::signedPayload(
            'invoice.payment_failed',
            ['metadata' => ['user_id' => (string) $user->id]],
            $secret
        );

        $this->assertSame(200, self::sendWebhook($payload, $signature)->getStatusCode());

        $access = PlanAccess::forUser($user->id)[0];
        $this->assertSame('past_due', $access->status);
        $this->assertTrue(PlanAccess::hasMonthly($user->id), 'The grace period keeps monthly features visible.');

        // After the grace period the monthly plan no longer counts as active.
        $access->update(['expires_at' => now()->subDay()]);
        $this->assertFalse(PlanAccess::hasMonthly($user->id));
    }

    public function test_a_refund_makes_the_plan_inactive(): void
    {
        $secret = 'whsec_test_secret';
        config(['services.stripe.webhook_secret' => $secret]);
        $user = $this->user();

        PlanAccess::grant($user->id, 'full_plan');

        [$payload, $signature] = self::signedPayload(
            'refund.created',
            ['metadata' => ['user_id' => (string) $user->id, 'plan' => 'full_plan']],
            $secret
        );

        $this->assertSame(200, self::sendWebhook($payload, $signature)->getStatusCode());

        $this->assertFalse(PlanAccess::hasFullPlan($user->id));
        $this->assertSame('inactive', PlanAccess::forUser($user->id)[0]->status);
    }

    public function test_cancelling_the_monthly_plan_leaves_a_paid_full_plan_unlocked(): void
    {
        $user = $this->user();
        PlanAccess::grant($user->id, 'full_plan');
        PlanAccess::grant($user->id, 'monthly');

        PlanAccess::markCanceled($user->id, now()->toIso8601String());

        $this->assertTrue(PlanAccess::hasFullPlan($user->id), 'The one-time full plan survives the monthly cancellation.');
        $this->assertFalse(PlanAccess::hasMonthly($user->id));
    }
}
