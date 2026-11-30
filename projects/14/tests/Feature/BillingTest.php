<?php

namespace Tests\Feature;

use App\Models\AccessGrant;
use App\Models\ActivityLog;
use App\Models\AskRequest;
use App\Models\InvoiceRecord;
use App\Models\PlanSubscription;
use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Support\Facades\Route;
use Tests\Support\FakeStripeBilling;
use Tests\TestCase;

class BillingTest extends TestCase
{
    private function user(string $key): User
    {
        return User::create([
            'workos_user_id' => 'workos_'.$key,
            'email' => $key.'@example.com',
            'name' => ucfirst($key),
        ]);
    }

    /**
     * Stripe signs every webhook payload; Cashier's middleware rejects an
     * unsigned one. Sign it the way Stripe does so the real endpoint is hit.
     */
    private function stripeWebhook(array $payload)
    {
        $body = json_encode($payload);
        $timestamp = time();
        $signature = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, config('cashier.webhook.secret'));

        return $this->json('POST', '/stripe/webhook', $payload, ['Stripe-Signature' => $signature]);
    }

    private function withStripe(): User
    {
        // Swap the Stripe adapter for the test double: the app's rules (plan
        // rows, grants, invoices) run, no network call is made.
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);

        return $this->user('stripe');
    }

    public function test_the_billing_page_lists_both_plans_and_explains_missing_keys(): void
    {
        $response = $this->actingAs($this->user('billing'))->get('/billing');

        $response->assertOk();
        $response->assertSee('One confident pick');
        $response->assertSee('Unlimited asks');
        $response->assertSee("Billing isn't set up yet", false);
        $response->assertSee('$15/mo');
    }

    public function test_checkout_is_blocked_with_a_clear_reason_while_the_keys_are_placeholders(): void
    {
        $response = $this->actingAs($this->user('placeholders'))->post('/billing/subscribe', ['plan' => 'unlimited']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
    }

    public function test_cashier_registers_the_stripe_webhook_endpoint(): void
    {
        $urls = collect(Route::getRoutes()->getRoutes())->map(fn ($route) => $route->uri())->all();

        $this->assertContains('stripe/webhook', $urls);
    }

    public function test_starting_checkout_through_stripe_creates_a_customer_reference(): void
    {
        $user = $this->withStripe();

        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'unlimited'])->assertRedirect('/billing');

        $this->assertSame('cus_mock_unlimited', $user->refresh()->stripe_id);
        $this->assertNull(PlanSubscription::forUser($user)); // the plan row arrives with the webhook
    }

    public function test_the_stripe_webhook_records_the_plan_status_and_unlocks_unlimited_asks(): void
    {
        $user = $this->withStripe();
        $user->stripe_id = 'cus_mock_1';
        $user->save();

        $this->stripeWebhook([
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'id' => 'sub_mock_1',
                    'customer' => 'cus_mock_1',
                    'status' => 'active',
                    'items' => ['data' => [['id' => 'si_mock', 'price' => ['id' => 'price_unlimited', 'product' => 'prod_unlimited']]]],
                ],
            ],
        ])->assertOk();

        $subscription = PlanSubscription::forUser($user);
        $this->assertSame('unlimited', $subscription->plan);
        $this->assertSame('active', $subscription->status);
        $this->assertSame('sub_mock_1', $subscription->stripe_subscription_id);

        $this->assertTrue($user->canAsk());

        foreach (['Dinner', 'Brunch'] as $occasion) {
            $this->actingAs($user)->post('/asks', [
                'city' => 'Cincinnati',
                'occasion' => $occasion,
                'budget_band' => '$25–50',
                'vibe' => 'Casual',
                'dietary_need' => 'None',
                'time_available' => '1–2 hours',
            ]);
        }

        $this->assertSame(2, AskRequest::count());
        $this->assertSame('pending', AskRequest::orderBy('id', 'desc')->first()->status);
    }

    public function test_a_one_time_payment_grants_exactly_one_ask_and_leaves_an_invoice(): void
    {
        $user = $this->withStripe();
        $user->stripe_id = 'cus_mock_2';
        $user->save();

        $this->stripeWebhook([
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => 'pi_mock_2',
                    'customer' => 'cus_mock_2',
                    'amount' => 500,
                    'status' => 'succeeded',
                ],
            ],
        ])->assertOk();

        $this->assertSame(1, AccessGrant::where('user_id', $user->id)->count());
        $this->assertSame(500, InvoiceRecord::where('user_id', $user->id)->first()->amount);
        $this->assertTrue($user->canAsk());

        $this->actingAs($user)->get('/invoices')->assertOk()->assertSee('pi_mock_2');

        $this->actingAs($user)->post('/asks', [
            'city' => 'Cincinnati',
            'occasion' => 'Dinner',
            'budget_band' => '$25–50',
            'vibe' => 'Casual',
            'dietary_need' => 'None',
            'time_available' => '1–2 hours',
        ]);

        $this->assertFalse($user->canAsk());
        $this->assertSame('spent', AccessGrant::where('user_id', $user->id)->first()->status);
    }

    public function test_cancelling_the_plan_closes_unlimited_access_at_once(): void
    {
        $user = $this->withStripe();
        $user->stripe_id = 'cus_mock_3';
        $user->save();

        PlanSubscription::create([
            'user_id' => $user->id,
            'plan' => 'unlimited',
            'stripe_subscription_id' => 'sub_mock_3',
            'status' => 'active',
        ]);
        AccessGrant::create([
            'user_id' => $user->id,
            'grant_type' => 'unlimited',
            'amount' => 1500,
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->post('/billing/cancel');
        $response->assertRedirect('/billing');
        $response->assertSessionHas('status', 'Subscription cancelled. Unlimited asks are closed.');

        $this->assertSame('canceled', PlanSubscription::forUser($user)->status);
        $this->assertSame('expired', AccessGrant::where('user_id', $user->id)->first()->status);
        $this->assertFalse($user->canAsk());

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('asks locked');

        $this->assertTrue(ActivityLog::where('user_id', $user->id)->where('action', 'billing:cancelled')->exists());
    }
}
