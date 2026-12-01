<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\TemplateDownload;
use App\Models\User;
use App\Services\StripeBilling;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\FakeStripeBilling;
use Tests\TestCase;

class BillingTest extends TestCase
{
    protected function withFakeStripe(): void
    {
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);
    }

    public function test_the_billing_page_lists_both_products_and_says_when_stripe_is_missing(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_billing_1']);

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $response->assertSee('Template Pack');
        $response->assertSee('$19');
        $response->assertSee('Rate Review');
        $response->assertSee('$126');
        $response->assertSee('Stripe is not configured');
        $this->assertSame(0, Order::count());
    }

    public function test_buying_without_stripe_keys_creates_no_order_and_no_access(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_billing_2']);

        $response = $this->actingAs($user)->post('/billing/buy', ['product' => 'template_pack']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertFalse($user->fresh()->hasTemplatePack());
    }

    public function test_an_unknown_product_is_rejected(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_billing_3']);

        $response = $this->actingAs($user)->post('/billing/buy', ['product' => 'something_else']);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
    }

    public function test_checkout_records_a_pending_order_before_stripe_confirms_payment(): void
    {
        $this->withFakeStripe();
        $user = User::factory()->create(['workos_id' => 'user_billing_4']);

        $response = $this->actingAs($user)->post('/billing/buy', ['product' => 'template_pack']);

        $response->assertRedirect();

        $order = Order::where('user_id', $user->id)->first();

        $this->assertNotNull($order);
        $this->assertSame('pending', $order->status);
        $this->assertSame(19.0, $order->amount);
    }

    public function test_a_paid_template_pack_unlocks_the_downloads(): void
    {
        $this->withFakeStripe();
        $user = User::factory()->create(['workos_id' => 'user_billing_5']);

        $this->actingAs($user)->post('/billing/buy', ['product' => 'template_pack']);
        $order = Order::where('user_id', $user->id)->first();

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'chk_mock_123',
                    'metadata' => ['order_id' => (string) $order->id],
                ],
            ],
        ]));

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('true', Setting::get('template_pack_unlocked', 'false'));
        $this->assertTrue($user->fresh()->hasTemplatePack());
        $this->assertSame('Template Pack', $user->fresh()->planName());

        $page = $this->actingAs($user)->get('/templates');
        $page->assertOk();
        $page->assertSee('Unlocked');

        $download = $this->actingAs($user)->get('/templates/download/freelancer-pricing-proposal.md');

        $download->assertOk();
        $this->assertStringContainsString('Freelancer Pricing Proposal Template', $download->getContent());
        $this->assertSame(1, TemplateDownload::count());
    }

    public function test_a_download_without_a_paid_order_is_blocked(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_billing_6']);

        $response = $this->actingAs($user)->get('/templates/download/freelancer-pricing-proposal.md');

        $response->assertRedirect('/templates');
        $response->assertSessionHas('error');
        $this->assertSame(0, TemplateDownload::count());
    }

    public function test_a_failed_payment_grants_no_access_and_shows_the_message(): void
    {
        $this->withFakeStripe();
        $user = User::factory()->create(['workos_id' => 'user_billing_7']);

        $this->actingAs($user)->post('/billing/buy', ['product' => 'template_pack']);
        $order = Order::where('user_id', $user->id)->first();

        event(new WebhookReceived([
            'type' => 'payment_intent.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'pi_mock_failed',
                    'metadata' => ['order_id' => (string) $order->id],
                ],
            ],
        ]));

        $this->assertSame('failed', $order->fresh()->status);
        $this->assertFalse($user->fresh()->hasTemplatePack());
        $this->assertSame('Free', $user->fresh()->planName());

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $response->assertSee('Stripe could not process the charge');

        $this->actingAs($user)->get('/templates/download/freelancer-pricing-proposal.md')
            ->assertRedirect('/templates');
    }

    public function test_a_refund_withdraws_the_access(): void
    {
        $this->withFakeStripe();
        $user = User::factory()->create(['workos_id' => 'user_billing_8']);

        $this->actingAs($user)->post('/billing/buy', ['product' => 'template_pack']);
        $order = Order::where('user_id', $user->id)->first();

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'chk_mock_456', 'metadata' => ['order_id' => (string) $order->id]]],
        ]));

        event(new WebhookReceived([
            'type' => 'refund.created',
            'data' => ['object' => ['payment_intent' => 'chk_mock_456']],
        ]));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertFalse($user->fresh()->hasTemplatePack());
        $this->assertSame('Free', $user->fresh()->planName());
    }
}
