<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\PilotSignup;
use App\Models\Product;
use App\Models\Rule;
use App\Models\User;
use Database\Seeders\OwnPackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

/**
 * The money path: Stripe Checkout is created by Cashier, and the webhook
 * Cashier hands us is what creates the order, issues the license, attaches
 * the download link, and records the named buyer.
 */
class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OwnPackSeeder::class);
    }

    private function webhook(array $payload): void
    {
        event(new WebhookReceived($payload));
    }

    public function test_the_buy_button_says_billing_is_not_configured_when_stripe_keys_are_missing(): void
    {
        $user = User::factory()->create();
        $product = Product::where('slug', 'starter-pack')->first();

        $response = $this->actingAs($user)->post('/checkout/'.$product->id, [
            'buyer_name' => 'Alex',
            'buyer_email' => 'alex@example.com',
        ]);

        $response->assertRedirect('/catalog/starter-pack');
        $response->assertSessionHas('error', 'Billing isn\'t set up for this app yet. Add this app\'s Stripe keys and Price IDs to .env, then try again.');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, License::count());
    }

    public function test_a_paid_stripe_checkout_creates_the_order_and_issues_the_license_and_download(): void
    {
        $user = User::factory()->create(['name' => 'Alex', 'email' => 'alex@example.com']);
        $product = Product::where('slug', 'starter-pack')->first();

        $this->webhook([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_001',
                    'payment_intent' => 'pi_test_001',
                    'order' => 'ord_test_001',
                    'metadata' => [
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'amount_cents' => 9900,
                        'buyer_name' => 'Alex',
                        'buyer_email' => 'alex@example.com',
                    ],
                ],
            ],
        ]);

        $order = Order::where('stripe_payment_intent_id', 'pi_test_001')->first();
        $this->assertNotNull($order);
        $this->assertSame('paid', $order->status);
        $this->assertSame(9900, $order->amount_cents);
        $this->assertSame('ord_test_001', $order->stripe_order_id);

        $license = License::where('user_id', $user->id)->where('product_id', $product->id)->first();
        $this->assertNotNull($license);
        $this->assertSame('active', $license->status);
        $this->assertMatchesRegularExpression('/^OWNPACK-[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $license->license_key);
        $this->assertNotEmpty($license->download_token);

        $download = $license->downloads->first();
        $this->assertNotNull($download);
        $this->assertTrue($download->expires_at->gt(now()));

        $this->assertSame('Alex, solo creator', Rule::value('first_named_buyer'));
        $this->assertSame(['issued'], $license->events->pluck('event_type')->all());
    }

    public function test_replaying_the_same_webhook_does_not_create_a_second_order_or_license(): void
    {
        $user = User::factory()->create();
        $product = Product::where('slug', 'starter-pack')->first();

        $payload = [
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_002',
                    'payment_intent' => 'pi_test_002',
                    'metadata' => [
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'amount_cents' => 4900,
                        'buyer_name' => 'Alex',
                        'buyer_email' => 'alex@example.com',
                    ],
                ],
            ],
        ];

        $this->webhook($payload);
        $this->webhook($payload);

        $this->assertSame(1, Order::where('stripe_payment_intent_id', 'pi_test_002')->count());
        $this->assertSame(1, License::where('user_id', $user->id)->count());
    }

    public function test_a_failed_payment_leaves_no_license_and_lands_in_the_audit_trail(): void
    {
        $user = User::factory()->create();
        $product = Product::where('slug', 'starter-pack')->first();

        Order::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'stripe_checkout_session_id' => 'cs_test_fail',
            'stripe_payment_intent_id' => 'pi_test_fail',
            'amount_cents' => 9900,
            'status' => 'pending',
            'buyer_name' => 'Alex',
            'buyer_email' => 'alex@example.com',
        ]);

        $this->webhook([
            'type' => 'payment_intent.payment_failed',
            'data' => ['object' => ['id' => 'pi_test_fail']],
        ]);

        $this->assertSame('failed', Order::where('stripe_payment_intent_id', 'pi_test_fail')->first()->status);
        $this->assertSame(0, License::count());

        $admin = User::factory()->create(['email' => config('ownpack.admin_email')]);
        $response = $this->actingAs($admin)->get('/admin/audit');

        $response->assertOk();
        $response->assertSee('Failed payments');
        $response->assertSee('pi_test_fail');
    }

    public function test_a_refund_revokes_the_license_and_stops_the_download(): void
    {
        $user = User::factory()->create();
        $product = Product::where('slug', 'starter-pack')->first();

        $this->webhook([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_refund',
                    'payment_intent' => 'pi_test_refund',
                    'metadata' => [
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'amount_cents' => 9900,
                        'buyer_name' => 'Alex',
                        'buyer_email' => 'alex@example.com',
                    ],
                ],
            ],
        ]);

        $this->webhook([
            'type' => 'refund.created',
            'data' => ['object' => ['id' => 're_test_001', 'payment_intent' => 'pi_test_refund']],
        ]);

        $license = License::where('user_id', $user->id)->first();

        $this->assertSame('revoked', $license->status);
        $this->assertNotNull($license->revoked_at);
        $this->assertFalse($license->isActive());
        $this->assertSame(['issued', 'revoked'], $license->events->pluck('event_type')->all());
    }

    public function test_pilot_signup_is_recorded_as_pending_and_becomes_paid_only_when_stripe_confirms(): void
    {
        $user = User::factory()->create(['name' => 'Alex', 'email' => 'alex@example.com']);
        $pilot = Product::where('slug', 'ownpack-pilot')->first();

        $response = $this->actingAs($user)->post('/pilot', [
            'buyer_name' => 'Alex',
            'buyer_email' => 'alex@example.com',
        ]);

        // Stripe is not configured in tests, so the charge cannot start and the
        // buyer is told exactly that instead of being charged.
        $response->assertRedirect('/catalog/ownpack-pilot');
        $response->assertSessionHas('error');

        $signup = PilotSignup::where('buyer_email', 'alex@example.com')->first();
        $this->assertNotNull($signup);
        $this->assertSame('pending', $signup->status);
        $this->assertSame(1, PilotSignup::count());

        $this->webhook([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_pilot',
                    'payment_intent' => 'pi_test_pilot',
                    'metadata' => [
                        'user_id' => $user->id,
                        'product_id' => $pilot->id,
                        'amount_cents' => 4900,
                        'buyer_name' => 'Alex',
                        'buyer_email' => 'alex@example.com',
                    ],
                ],
            ],
        ]);

        $this->assertSame('paid', PilotSignup::where('buyer_email', 'alex@example.com')->first()->status);
        $this->assertSame('pi_test_pilot', PilotSignup::where('buyer_email', 'alex@example.com')->first()->stripe_payment_intent_id);
        $this->assertSame(1, PilotSignup::count());
        $this->assertSame(1, License::where('product_id', $pilot->id)->count());
    }

    public function test_the_account_page_shows_the_license_key_and_the_download_link(): void
    {
        $user = User::factory()->create();
        $product = Product::where('slug', 'starter-pack')->first();

        $this->webhook([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_view',
                    'payment_intent' => 'pi_test_view',
                    'metadata' => [
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'amount_cents' => 9900,
                        'buyer_name' => 'Alex',
                        'buyer_email' => 'alex@example.com',
                    ],
                ],
            ],
        ]);

        $license = License::where('user_id', $user->id)->first();

        $response = $this->actingAs($user)->get('/licenses');

        $response->assertOk();
        $response->assertSee($license->license_key);
        $response->assertSee('/download/'.$license->download_token);
        $response->assertSee('One-time license');

        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee('OwnPack Starter Pack');
    }
}
