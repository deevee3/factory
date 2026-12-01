<?php

namespace Tests\Feature;

use App\Models\PlanState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;
    private function userWithStripeCustomer(): User
    {
        $user = User::create([
            'workos_id' => 'user_webhook_'.uniqid(),
            'email' => 'pilot-'.uniqid().'@example.com',
            'name' => 'Pilot Subscriber',
        ]);

        // Cashier stores the Stripe customer id on the user row; the webhook
        // listener uses it to find the account behind a subscription event.
        $user->stripe_id = 'cus_test_pilot';
        $user->save();

        return $user;
    }

    public function test_subscription_created_activates_the_pilot_plan(): void
    {
        $user = $this->userWithStripeCustomer();

        Event::dispatch(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'id' => 'sub_test_pilot',
                'customer' => 'cus_test_pilot',
                'status' => 'active',
            ]],
        ]));

        $plan = PlanState::where('user_id', $user->id)->first();
        $this->assertSame('Pilot', $plan->plan);
        $this->assertSame('active', $plan->status);
        $this->assertSame('sub_test_pilot', $plan->stripe_subscription_id);
        $this->assertTrue($user->fresh()->isPaid());
    }

    public function test_past_due_is_not_treated_as_active_access(): void
    {
        $user = $this->userWithStripeCustomer();

        Event::dispatch(new WebhookReceived([
            'type' => 'customer.subscription.updated',
            'data' => ['object' => [
                'id' => 'sub_test_pilot',
                'customer' => 'cus_test_pilot',
                'status' => 'past_due',
            ]],
        ]));

        $plan = PlanState::where('user_id', $user->id)->first();
        $this->assertSame('Free', $plan->plan);
        $this->assertSame('failed', $plan->status);
        $this->assertFalse($user->fresh()->isPaid());
    }

    public function test_subscription_deleted_returns_the_account_to_free(): void
    {
        $user = $this->userWithStripeCustomer();

        Event::dispatch(new WebhookReceived([
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => [
                'id' => 'sub_test_pilot',
                'customer' => 'cus_test_pilot',
                'status' => 'canceled',
            ]],
        ]));

        $plan = PlanState::where('user_id', $user->id)->first();
        $this->assertSame('Free', $plan->plan);
        $this->assertSame('cancelled', $plan->status);
    }

    public function test_unrelated_webhook_events_do_not_change_the_plan(): void
    {
        $user = $this->userWithStripeCustomer();

        Event::dispatch(new WebhookReceived([
            'type' => 'invoice.created',
            'data' => ['object' => ['id' => 'in_test_123', 'customer' => 'cus_test_pilot']],
        ]));

        $this->assertSame(0, PlanState::where('user_id', $user->id)->count());
    }

    /**
     * The endpoint itself, through Cashier's VerifyWebhookSignature middleware:
     * the header format Stripe sends is t=<timestamp>,v1=<hmac of "<ts>.<body>">
     * with the app's own STRIPE_WEBHOOK_SECRET.
     */
    public function test_the_webhook_endpoint_accepts_a_payload_signed_with_this_app_s_secret(): void
    {
        config(['cashier.webhook.secret' => 'whsec_local_test_secret']);

        $user = $this->userWithStripeCustomer();

        $payload = [
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'id' => 'sub_http_pilot',
                'customer' => 'cus_test_pilot',
                'status' => 'active',
                'items' => ['data' => [[
                    'id' => 'si_http_pilot',
                    'price' => ['id' => 'price_pilot_local', 'product' => 'prod_signalteardown'],
                    'quantity' => 1,
                ]]],
            ]],
        ];
        $body = json_encode($payload); // exactly what the test request sends

        $timestamp = time();
        $signature = 't=' . $timestamp . ',v1=' . hash_hmac('sha256', $timestamp . '.' . $body, 'whsec_local_test_secret');

        $response = $this->json('POST', '/stripe/webhook', $payload, ['Stripe-Signature' => $signature]);

        $response->assertOK();
        $this->assertSame('active', $user->fresh()->subscription('default')->stripe_status);

        $plan = PlanState::where('user_id', $user->id)->first();
        $this->assertNotNull($plan);
        $this->assertSame('Pilot', $plan->plan);
        $this->assertSame('active', $plan->status);
        $this->assertSame('sub_http_pilot', $plan->stripe_subscription_id);
    }

    public function test_the_webhook_endpoint_rejects_a_payload_it_cannot_verify(): void
    {
        config(['cashier.webhook.secret' => 'whsec_local_test_secret']);

        $user = $this->userWithStripeCustomer();

        $payload = [
            'type' => 'customer.subscription.created',
            'data' => ['object' => ['id' => 'sub_http_pilot', 'customer' => 'cus_test_pilot', 'status' => 'active']],
        ];
        $body = json_encode($payload);

        // Right shape, wrong secret: nothing is mirrored into app32_plan_states.
        $timestamp = time();
        $signature = 't=' . $timestamp . ',v1=' . hash_hmac('sha256', $timestamp . '.' . $body, 'whsec_not_our_secret');

        $response = $this->json('POST', '/stripe/webhook', $payload, ['Stripe-Signature' => $signature]);

        $response->assertForbidden();
        $this->assertSame(0, PlanState::where('user_id', $user->id)->count());
    }
}
