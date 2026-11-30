<?php

namespace Tests\Unit;

use App\Models\BillingEvent;
use App\Models\Profile;
use App\Models\User;
use App\Services\StripeBilling;
use Tests\TestCase;

class StripeBillingTest extends TestCase
{
    public function test_placeholder_or_missing_keys_mean_checkout_is_not_available(): void
    {
        config(['services.stripe.key' => 'pk_test_XXXXXXXXXXXXXXXXXXXXXXXX']);
        config(['services.stripe.secret' => 'sk_test_XXXXXXXXXXXXXXXXXXXXXXXX']);

        $this->assertFalse((new StripeBilling())->isConfigured());
        $this->assertNull((new StripeBilling())->priceId('monthly'));

        config(['services.stripe.key' => '']);
        config(['services.stripe.secret' => '']);

        $this->assertFalse((new StripeBilling())->isConfigured());
    }

    public function test_real_keys_make_checkout_available_and_resolve_the_plan_prices(): void
    {
        config([
            'services.stripe.key' => 'pk_test_realkey123',
            'services.stripe.secret' => 'sk_test_realkey123',
            'services.stripe.price_monthly' => 'price_monthly_real',
            'services.stripe.price_season' => 'price_season_real',
        ]);

        $billing = new StripeBilling();

        $this->assertTrue($billing->isConfigured());
        $this->assertSame('price_monthly_real', $billing->priceId('monthly'));
        $this->assertSame('price_season_real', $billing->priceId('season'));
        $this->assertNull($billing->priceId('bogus'));
    }

    public function test_webhook_status_writes_the_plan_status_the_pricing_and_the_event(): void
    {
        $user = User::factory()->create(['workos_id' => 'billing_unit_'.uniqid()]);
        $user->stripe_id = 'cus_unit_1';
        $user->save();

        config(['services.stripe.price_season' => 'price_season_49']);

        (new StripeBilling())->handleWebhook([
            'id' => 'evt_unit_1',
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'customer' => 'cus_unit_1',
                'status' => 'trialing',
                'current_period_end' => now()->addDays(14)->timestamp,
                'items' => ['data' => [['price' => ['id' => 'price_season_49', 'unit_amount' => 4900]]]],
            ]],
        ]);

        $event = BillingEvent::where('user_id', $user->id)->first();

        $this->assertSame('evt_unit_1', $event->stripe_event_id);
        $this->assertSame('active', $event->status);
        $this->assertSame('season', $event->plan);
        $this->assertSame(49.0, $event->amount);
        $this->assertSame('paid', $user->profile->refresh()->plan_status);
        $this->assertSame('paid', $user->refresh()->role);
    }

    public function test_failed_and_expired_subscriptions_are_recorded_as_grace(): void
    {
        $user = User::factory()->create(['workos_id' => 'billing_unit_'.uniqid()]);
        $user->stripe_id = 'cus_unit_2';
        $user->save();

        (new StripeBilling())->handleWebhook([
            'id' => 'evt_unit_failed',
            'type' => 'invoice.payment_failed',
            'data' => ['object' => ['customer' => 'cus_unit_2', 'status' => 'past_due']],
        ]);

        $this->assertSame('failed', BillingEvent::where('user_id', $user->id)->first()->status);
        $this->assertSame('grace', $user->profile->refresh()->plan_status);
        $this->assertTrue($user->profile->isPaid()); // inside the 7-day grace window

        (new StripeBilling())->handleWebhook([
            'id' => 'evt_unit_expired',
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['customer' => 'cus_unit_2', 'status' => 'incomplete_expired']],
        ]);

        $this->assertSame('cancelled', BillingEvent::where('user_id', $user->id)->latest('id')->first()->status);
        $this->assertFalse($user->profile->refresh()->isPaid());
    }

    public function test_a_duplicate_webhook_is_recorded_once(): void
    {
        $user = User::factory()->create(['workos_id' => 'billing_unit_'.uniqid()]);
        $user->stripe_id = 'cus_unit_3';
        $user->save();

        $payload = [
            'id' => 'evt_duplicate',
            'type' => 'customer.subscription.updated',
            'data' => ['object' => ['customer' => 'cus_unit_3', 'status' => 'active']],
        ];

        (new StripeBilling())->handleWebhook($payload);
        (new StripeBilling())->handleWebhook($payload);

        $this->assertSame(1, BillingEvent::count());
        $this->assertSame('active', BillingEvent::where('stripe_event_id', 'evt_duplicate')->first()->status);
        $this->assertSame('paid', Profile::where('user_id', $user->id)->first()->plan_status);
    }
}
