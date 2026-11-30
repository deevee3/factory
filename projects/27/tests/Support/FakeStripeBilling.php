<?php

namespace Tests\Support;

use App\Models\User;
use App\Services\StripeBilling;

/**
 * Test double for the Stripe adapter: exercises the charge, checkout, and
 * cancel paths without any network call. The app never uses this class.
 */
class FakeStripeBilling extends StripeBilling
{
    public bool $chargeFails = false;

    public function isConfigured(): bool
    {
        return true;
    }

    public function priceId(string $plan): ?string
    {
        return 'price_mock_'.$plan;
    }

    public function startSubscription(User $user, string $plan): array
    {
        $user->stripe_id = 'cus_mock_'.$plan;
        $user->save();

        return [
            'redirect' => redirect('/checkout/success'),
            'stripe_subscription_id' => 'sub_mock_'.$plan,
            'stripe_customer_id' => 'cus_mock_'.$plan,
        ];
    }

    public function chargeOnce(User $user, string $plan): array
    {
        if ($this->chargeFails) {
            return [
                'stripe_payment_id' => null,
                'status' => 'failed',
                'error' => 'card_declined',
            ];
        }

        return [
            'stripe_payment_id' => 'ch_mock_'.$plan,
            'status' => 'completed',
            'error' => null,
        ];
    }

    public function cancel(User $user): void
    {
        // Deliberately does nothing: the real adapter needs live Stripe keys.
    }
}
