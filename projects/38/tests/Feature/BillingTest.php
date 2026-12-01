<?php

namespace Tests\Feature;

use App\Models\BillingEvent;
use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

/**
 * Stripe Cashier billing: the $9/mo Hangover Recovery subscription and the
 * $250 Gamblers Anonymous pilot. Placeholder keys keep checkout closed with a
 * clear message instead of a Stripe error, and Cashier's own webhook route
 * stays signature-verified while the app's listener sets the plan and writes
 * the audit row.
 */
class BillingTest extends TestCase
{
    use RefreshDatabase;

    private function user(?string $stripeId = null, string $plan = 'free'): User
    {
        $user = User::create([
            'workos_user_id' => 'workos_'.uniqid(),
            'email' => 'billing-'.uniqid().'@example.com',
            'display_name' => 'Billing user',
            'plan' => $plan,
        ]);

        // Cashier owns the stripe_id column, so it is set directly (the way
        // Cashier's createCustomer does), not through mass assignment.
        if ($stripeId !== null) {
            $user->stripe_id = $stripeId;
            $user->save();
        }

        return $user;
    }

    public function test_the_billing_page_lists_both_products_and_the_current_plan(): void
    {
        $response = $this->actingAs($this->user())->get('/billing');

        $response->assertStatus(200);
        $response->assertSee('Hangover Recovery');
        $response->assertSee('$9/mo');
        $response->assertSee('Gamblers Anonymous pilot');
        $response->assertSee('$250 one-time');
    }

    public function test_placeholder_stripe_keys_keep_checkout_closed_with_a_clear_message(): void
    {
        config([
            'services.stripe.key' => 'replace_with_app_stripe_publishable_key',
            'services.stripe.secret' => 'replace_with_app_stripe_secret_key',
            'services.stripe.price_recovery' => 'replace_with_hangover_recovery_price_id',
            'services.stripe.price_pilot' => 'replace_with_gamblers_anonymous_pilot_price_id',
        ]);

        $billing = new StripeBilling();
        $this->assertFalse($billing->isConfigured());
        $this->assertNull($billing->priceId('recovery'));

        $user = $this->user();

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'recovery']);
        $response->assertRedirect('/billing');
        $response->assertSessionHas('error', 'Stripe is not configured for this app yet. Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET and STRIPE_PRICE_RECOVERY in .env, then subscribe.');

        $response = $this->actingAs($user)->post('/billing/pilot');
        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');

        $this->assertSame(0, BillingEvent::where('user_id', $user->id)->count());
    }

    public function test_the_billing_portal_needs_a_stripe_customer_and_reports_it_clearly(): void
    {
        // No Stripe customer yet: the portal is not a dead end, it says why.
        $response = $this->actingAs($this->user())->post('/billing/portal');
        $response->assertRedirect('/billing');
        $response->assertSessionHas('error', 'No Stripe account is attached to this user yet. Subscribe to Hangover Recovery, or set STRIPE_KEY and STRIPE_SECRET in .env, to open the billing portal.');

        $response = $this->actingAs($this->user('cus_hangover_marcus'))->post('/billing/portal');
        $response->assertRedirect('/billing');
        $response->assertSessionHas('error', 'No Stripe account is attached to this user yet. Subscribe to Hangover Recovery, or set STRIPE_KEY and STRIPE_SECRET in .env, to open the billing portal.');
    }

    public function test_real_price_ids_are_read_from_the_app_config(): void
    {
        config([
            'services.stripe.key' => 'pk_test_hangover_ledger',
            'services.stripe.secret' => 'sk_test_hangover_ledger',
            'services.stripe.price_recovery' => 'price_Recovery9',
            'services.stripe.price_pilot' => 'price_Pilot250',
        ]);

        $billing = new StripeBilling();

        $this->assertTrue($billing->isConfigured());
        $this->assertSame('price_Recovery9', $billing->priceId('recovery'));
        $this->assertSame('price_Pilot250', $billing->priceId('pilot'));
    }

    public function test_cancelling_without_a_subscription_is_safe_and_reports_the_plan(): void
    {
        $user = $this->user('recovery');

        $response = $this->actingAs($user)->post('/billing/cancel');

        $response->assertRedirect('/billing');
        $user->refresh();
        $this->assertSame('free', $user->plan);
        $this->assertSame(1, BillingEvent::where('user_id', $user->id)->count());
    }

    public function test_cashier_s_webhook_route_rejects_a_request_without_a_valid_signature(): void
    {
        config(['cashier.webhook.secret' => 'wh_test_placeholder']);

        // No Stripe-Signature header: Cashier's VerifyWebhookSignature middleware
        // rejects the request before any handler runs.
        $response = $this->postRawWebhook('{"type":"customer.subscription.created"}', null);

        $response->assertStatus(403);
        $this->assertSame(0, BillingEvent::count());
    }

    public function test_a_signature_verified_webhook_reaches_the_app_listener(): void
    {
        $secret = 'wh_test_placeholder';
        config(['cashier.webhook.secret' => $secret]);

        $user = $this->user('cus_hangover_5');

        $payload = json_encode([
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'id' => 'sub_hangover_5',
                    'customer' => 'cus_hangover_5',
                    'status' => 'active',
                    'items' => ['data' => [[
                        'id' => 'si_hangover_5',
                        'price' => ['id' => 'price_Recovery9', 'product' => 'prod_hangover'],
                        'unit_amount' => 900,
                        'quantity' => 1,
                    ]]],
                ],
            ],
        ]);

        $response = $this->postRawWebhook($payload, self::stripeSignature($payload, $secret));

        $response->assertStatus(200);
        $user->refresh();
        $this->assertSame('recovery', $user->plan);
        $this->assertSame(
            'customer.subscription.created',
            BillingEvent::where('user_id', $user->id)->first()->stripe_event_type
        );
    }

    /**
     * Stripe's documented webhook signature: HMAC-SHA256 over
     * "<timestamp>.<payload>" with the webhook secret, sent as "t=<ts>,v1=<sig>".
     */
    private static function stripeSignature(string $payload, string $secret): string
    {
        $timestamp = time();

        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }

    /**
     * Cashier verifies the raw request body, so the test posts a literal payload
     * instead of form fields.
     */
    private function postRawWebhook(string $payload, ?string $signature): TestResponse
    {
        $server = ['CONTENT_TYPE' => 'application/json'];

        if ($signature !== null) {
            $server['HTTP_STRIPE_SIGNATURE'] = $signature;
        }

        return new TestResponse(
            $this->app->handle(Request::create('/stripe/webhook', 'POST', [], [], [], $server, $payload))
        );
    }

    public function test_an_active_subscription_event_unlocks_the_paid_pages(): void
    {
        $user = $this->user('cus_hangover_1');

        event(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'id' => 'sub_hangover_1',
                    'customer' => 'cus_hangover_1',
                    'status' => 'active',
                    'items' => ['data' => [['unit_amount' => 900]]],
                ],
            ],
        ]));

        $user->refresh();
        $this->assertSame('recovery', $user->plan);

        $event = BillingEvent::where('user_id', $user->id)->first();
        $this->assertSame('customer.subscription.created', $event->stripe_event_type);
        $this->assertSame(9.0, (float) $event->amount);
        $this->assertSame('active', $event->status);

        $this->actingAs($user)->get('/weekly-review')->assertStatus(200);
    }

    public function test_a_failed_payment_locks_paid_pages_and_records_the_event(): void
    {
        $user = $this->user('cus_hangover_2', 'recovery');

        event(new WebhookReceived([
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'customer' => 'cus_hangover_2',
                    'status' => 'open',
                ],
            ],
        ]));

        $user->refresh();
        $this->assertSame('free', $user->plan);

        $event = BillingEvent::where('user_id', $user->id)->first();
        $this->assertSame('invoice.payment_failed', $event->stripe_event_type);
        $this->assertSame('past_due', $event->status);

        $this->actingAs($user)->get('/logbook')->assertRedirect('/billing');
    }

    public function test_a_cancelled_subscription_locks_paid_pages(): void
    {
        $user = $this->user('cus_hangover_3', 'recovery');

        event(new WebhookReceived([
            'type' => 'customer.subscription.deleted',
            'data' => [
                'object' => [
                    'customer' => 'cus_hangover_3',
                    'status' => 'canceled',
                ],
            ],
        ]));

        $user->refresh();
        $this->assertSame('free', $user->plan);
        $this->assertSame('cancelled', BillingEvent::where('user_id', $user->id)->first()->status);
    }

    public function test_a_one_time_pilot_payment_opens_a_pilot_seat(): void
    {
        $user = $this->user('cus_hangover_4');

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'customer' => 'cus_hangover_4',
                    'mode' => 'payment',
                    'amount' => 25000,
                    'metadata' => ['pilot_org' => 'gamblers_anonymous_north'],
                ],
            ],
        ]));

        $user->refresh();
        $this->assertSame('pilot', $user->plan);
        $this->assertSame('gamblers_anonymous_north', $user->pilot_org_id);

        $event = BillingEvent::where('user_id', $user->id)->first();
        $this->assertSame(250.0, (float) $event->amount);
        $this->assertSame('pilot_paid', $event->status);

        $this->actingAs($user)->get('/deposit-limits')->assertStatus(200);
    }

    public function test_a_subscription_event_for_an_unknown_stripe_customer_is_ignored(): void
    {
        event(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => ['object' => ['customer' => 'cus_someone_else', 'status' => 'active']],
        ]));

        $this->assertSame(0, BillingEvent::count());
    }
}
