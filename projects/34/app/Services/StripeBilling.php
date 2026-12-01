<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Stripe billing through Cashier. Clear Plate has its own Stripe product and
 * price (Pilot, $9/mo, STRIPE_PRICE_PILOT in .env); the keys are placeholders
 * until the app is pointed at a real Stripe account, and checkout stays off
 * rather than failing when they are missing.
 */
class StripeBilling
{
    public const PLANS = [
        'free' => 'Free',
        'pilot' => 'Pilot',
    ];

    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($key, 'replace_with_')
            && ! str_contains($secret, 'your_')
            && ! str_contains($secret, 'replace_with_');
    }

    public function priceId(): ?string
    {
        $priceId = (string) config('services.stripe.price_pilot');

        return $priceId !== '' && ! str_contains($priceId, 'replace_with_') ? $priceId : null;
    }

    /**
     * Start the Stripe Checkout subscription.
     *
     * @return array{redirect: RedirectResponse, stripe_subscription_id: ?string, stripe_customer_id: ?string}
     */
    public function startSubscription(User $user): array
    {
        $checkout = $user->newSubscription('default', $this->priceId())->checkout([
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
        ]);

        // Stripe's subscription id is only known once Checkout completes and
        // the webhook lands; Cashier fills it in then.
        return [
            'redirect' => $checkout,
            'stripe_subscription_id' => null,
            'stripe_customer_id' => $user->stripe_id,
        ];
    }

    public function cancel(User $user): void
    {
        $subscription = $user->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }
    }
}
