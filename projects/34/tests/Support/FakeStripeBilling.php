<?php

namespace Tests\Support;

use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;

/**
 * Stands in for Stripe in the test suite: no network, no keys. It returns a
 * redirect and mock ids so the app-side subscription record and the webhook
 * listener can be exercised for real.
 */
class FakeStripeBilling extends StripeBilling
{
    public function isConfigured(): bool
    {
        return true;
    }

    public function priceId(): ?string
    {
        return 'price_mock_pilot_9';
    }

    public function startSubscription(User $user): array
    {
        // Cashier stores the Stripe customer on the user row; the webhook
        // listener finds the account through it.
        $user->stripe_id = 'cus_mock_pilot';
        $user->save();

        return [
            'redirect' => new RedirectResponse('https://checkout.stripe.com/mock/pilot'),
            'stripe_subscription_id' => 'sub_mock_pilot',
            'stripe_customer_id' => 'cus_mock_pilot',
        ];
    }

    public function cancel(User $user): void
    {
        // No Stripe call in tests; BillingController records the cancellation
        // in ft_subscriptions and the plan status itself.
    }
}
