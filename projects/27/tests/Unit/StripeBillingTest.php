<?php

namespace Tests\Unit;

use App\Services\StripeBilling;
use Tests\TestCase;

class StripeBillingTest extends TestCase
{
    public function test_placeholder_values_are_not_treated_as_configuration(): void
    {
        config([
            'services.stripe.key' => 'pk_test_your_stripe_publishable_key_here',
            'services.stripe.secret' => 'sk_test_your_stripe_secret_key_here',
        ]);

        $this->assertFalse((new StripeBilling)->isConfigured());
    }

    public function test_real_keys_enable_the_checkout(): void
    {
        config([
            'services.stripe.key' => 'pk_test_51abcdefghij',
            'services.stripe.secret' => 'sk_test_51abcdefghij',
        ]);

        $this->assertTrue((new StripeBilling)->isConfigured());
    }

    public function test_price_ids_come_from_the_per_app_env_config(): void
    {
        config([
            'services.stripe.price_pay_per_call' => 'price_1HoldKeeperPayPerCall',
            'services.stripe.price_monthly' => 'price_1HoldKeeperMonthly',
        ]);

        $billing = new StripeBilling();

        $this->assertSame('price_1HoldKeeperPayPerCall', $billing->priceId('pay_per_call'));
        $this->assertSame('price_1HoldKeeperMonthly', $billing->priceId('monthly'));
        $this->assertNull($billing->priceId('enterprise'));
    }

    public function test_an_unconfigured_price_id_keeps_checkout_off(): void
    {
        config(['services.stripe.price_monthly' => 'price_monthly_your_stripe_price_id_here']);

        $this->assertNull((new StripeBilling)->priceId('monthly'));
    }

    public function test_the_plans_match_the_prd_prices_and_credit_counts(): void
    {
        $this->assertSame(500, StripeBilling::PLANS['pay_per_call']['cents']);
        $this->assertSame(1, StripeBilling::PLANS['pay_per_call']['credits']);
        $this->assertSame(1900, StripeBilling::PLANS['monthly']['cents']);
        $this->assertSame(3, StripeBilling::PLANS['monthly']['credits']);
    }
}
