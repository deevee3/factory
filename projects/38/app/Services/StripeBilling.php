<?php

namespace App\Services;

use App\Models\User;

/**
 * Stripe billing through Cashier. Hangover Ledger has its own Stripe products
 * and prices ($9/mo Hangover Recovery subscription, $250 Gamblers Anonymous
 * pilot); the keys are placeholders until the app is pointed at a real Stripe
 * account, and checkout stays off until then instead of failing.
 */
class StripeBilling
{
    public const PLANS = [
        'recovery' => ['name' => 'Hangover Recovery', 'price' => '$9/mo'],
        'pilot' => ['name' => 'Gamblers Anonymous pilot', 'price' => '$250 one-time'],
    ];

    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'replace_with_')
            && ! str_contains($secret, 'replace_with_');
    }

    public function priceId(string $plan): ?string
    {
        $priceId = (string) match ($plan) {
            'recovery' => config('services.stripe.price_recovery'),
            'pilot' => config('services.stripe.price_pilot'),
            default => '',
        };

        return $priceId !== '' && ! str_contains($priceId, 'replace_with_') ? $priceId : null;
    }

    /**
     * Start the $9/mo subscription through Stripe Checkout. Cashier records the
     * Stripe customer id; the subscription id lands with the webhook.
     *
     * @return array{redirect: \Laravel\Cashier\Checkout, stripe_subscription_id: ?string, stripe_customer_id: ?string}
     */
    public function startSubscription(User $user, string $plan): array
    {
        $checkout = $user->newSubscription('default', $this->priceId($plan))->checkout([
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
        ]);

        return [
            'redirect' => $checkout->redirect(),
            'stripe_subscription_id' => null,
            'stripe_customer_id' => $user->stripe_id,
        ];
    }

    /**
     * Start the one-time $250 pilot payment for an organisation such as
     * Gamblers Anonymous. The metadata is echoed back on the webhook so the
     * pilot seat is tied to the right organisation.
     */
    public function startPilotPayment(User $user): array
    {
        $checkout = $user->checkout($this->priceId('pilot'), [
            'metadata' => ['pilot_org' => 'gamblers_anonymous'],
        ]);

        return [
            'redirect' => $checkout->redirect(),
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
