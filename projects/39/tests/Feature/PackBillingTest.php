<?php

namespace Tests\Feature;

use App\Models\FocusSession;
use App\Models\PackPurchase;
use App\Services\PackCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;
use Tests\Support\FakePackCheckout;

class PackBillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FakePackCheckout::$calls = [];
    }

    public function test_billing_page_shows_the_free_plan_the_19_pack_and_the_missing_config_honestly(): void
    {
        $this->signIn();

        $response = $this->get('/billing');

        $response->assertOK();
        $response->assertSee('$19');
        $response->assertSee("Billing isn't set up yet", false);
        $response->assertSee('STRIPE_PRICE_PACK');
    }

    public function test_buying_without_stripe_configured_creates_no_purchase_and_names_the_env_values(): void
    {
        $this->signIn();

        $response = $this->post('/billing/buy-pack');

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('STRIPE_PRICE_PACK', session('error'));
        $this->assertSame(0, PackPurchase::count());
    }

    public function test_checkout_records_a_pending_purchase_for_19_and_the_stripe_webhook_unlocks_the_pack(): void
    {
        $user = $this->signIn();

        $this->app->bind(PackCheckout::class, FakePackCheckout::class);

        $r = $this->post('/billing/buy-pack')->assertRedirect('/billing');

        $purchase = PackPurchase::first();
        $this->assertNotNull($purchase);
        $this->assertSame(PackPurchase::STATUS_PENDING, $purchase->status);
        $this->assertSame(1900, $purchase->amount_cents);
        $this->assertSame('attention_repair_pack', FakePackCheckout::$calls[0]['product']);
        $this->assertSame('price_mock_pack_19', FakePackCheckout::$calls[0]['price']);

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => 'cs_mock_pack_001',
                'customer' => $user->fresh()->stripe_id,
                'payment_intent' => 'pi_mock_pack_001',
            ]],
        ]));

        $this->assertSame(PackPurchase::STATUS_PAID, $purchase->fresh()->status);
        $this->assertTrue($user->fresh()->hasPack());

        $this->actingAs($user->fresh());
        $this->get('/billing')->assertOK()->assertSee('Pack unlocked');
    }

    public function test_pack_templates_are_hidden_before_payment(): void
    {
        $this->signIn();

        $response = $this->get('/pack');

        $response->assertOK();
        $response->assertSee('Templates unlock after payment');
        $response->assertSee('hidden until Stripe marks the purchase as paid');
    }

    public function test_a_signed_in_user_cannot_start_a_pack_template_without_paying(): void
    {
        $user = $this->signIn();

        $item = \App\Models\PackItem::where('day', 1)->first();

        $response = $this->post(route('pack.start', $item));

        $response->assertRedirect('/pack');
        $this->assertStringContainsString('$19', session('error'));
        $this->assertSame(0, FocusSession::where('user_id', $user->id)->count());
    }

    public function test_pack_owners_see_the_seven_day_templates_and_starting_one_creates_a_preset_session(): void
    {
        $user = $this->signIn();
        $this->buyPack($user);

        $response = $this->get('/pack');
        $response->assertOK();
        $response->assertSee('Your pack templates');
        $this->assertCount(7, \App\Models\PackItem::inOrder());

        $item = \App\Models\PackItem::where('day', 3)->first();
        $start = $this->post(route('pack.start', $item));
        $start->assertRedirect();

        $session = FocusSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session);
        $this->assertSame($item->id, $session->pack_item_id);
        $this->assertSame($item->duration_minutes * 60, $session->duration_seconds);
        $this->get(route('sessions.show', $session))->assertOK()->assertSee('pack session');
    }

    public function test_a_failed_payment_leaves_the_pack_locked(): void
    {
        $user = $this->signIn();
        $this->buyPack($user);
        $this->assertTrue($user->fresh()->hasPack());

        event(new WebhookReceived([
            'type' => 'payment_intent.payment_failed',
            'data' => ['object' => ['id' => 'pi_mock_pack_001']],
        ]));

        $this->assertSame(PackPurchase::STATUS_FAILED, PackPurchase::first()->fresh()->status);
        $this->assertFalse($user->fresh()->hasPack());

        $this->actingAs($user->fresh());
        $this->get('/pack')->assertOK()->assertSee('Templates unlock after payment');
    }

    public function test_a_refund_revokes_pack_access_but_keeps_the_saved_sessions(): void
    {
        $user = $this->signIn();

        $this->post('/sessions', ['content_type_id' => 1, 'duration_minutes' => 25]);
        $sessionsBefore = FocusSession::where('user_id', $user->id)->count();

        $this->buyPack($user);
        $this->assertTrue($user->fresh()->hasPack());

        event(new WebhookReceived([
            'type' => 'refund.created',
            'data' => ['object' => [
                'id' => 're_mock_001',
                'payment_intent' => 'pi_mock_pack_001',
            ]],
        ]));

        $this->actingAs($user->fresh());

        $purchase = PackPurchase::first()->fresh();
        $this->assertSame(PackPurchase::STATUS_REFUNDED, $purchase->status);
        $this->assertNotNull($purchase->refunded_at);
        $this->assertFalse($user->fresh()->hasPack());
        $this->assertSame($sessionsBefore, FocusSession::where('user_id', $user->id)->count());

        $this->get('/history/export')->assertRedirect('/pack');
    }
}
