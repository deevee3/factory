<?php

namespace Tests\Support;

use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;

/**
 * StripeBilling used in tests. Only Cashier's network calls are replaced: the
 * real class still decides whether this app's Stripe is configured, so the
 * "keys are placeholders" path is tested against the real code.
 */
class FakeStripeBilling extends StripeBilling
{
    /**
     * Replace Stripe Checkout with a local redirect. The subscription id is
     * null here on purpose: Stripe's webhook is what fills it in.
     *
     * @return array{redirect: RedirectResponse, stripe_subscription_id: ?string, stripe_customer_id: ?string}
     */
    public function startSubscription(User $user, string $plan): array
    {
        return [
            'redirect' => redirect('/checkout/success?plan='.$plan),
            'stripe_subscription_id' => null,
            'stripe_customer_id' => $user->stripe_id,
        ];
    }
}
