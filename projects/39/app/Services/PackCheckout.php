<?php

namespace App\Services;

use App\Models\User;

/**
 * Stripe billing for Still Here: one product, the $19 "Finish-a-book pack",
 * bought once through Stripe Checkout (Cashier). There is no recurring plan,
 * so there is nothing to cancel — a refund is the only way back.
 *
 * The keys and the pack Price ID are per-app and stay placeholders until the
 * app is pointed at a real Stripe account; checkout then stays off and the
 * billing page says so instead of failing.
 */
class PackCheckout
{
    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'replace_with')
            && ! str_contains($secret, 'replace_with');
    }

    public function priceId(): ?string
    {
        $price = (string) config('services.stripe.price_pack');

        return $price !== '' && ! str_contains($price, 'replace_with') ? $price : null;
    }

    /**
     * Open Stripe Checkout for the pack.
     *
     * @return array{redirect: \Illuminate\Http\RedirectResponse, stripe_customer_id: ?string}
     */
    public function start(User $user): array
    {
        $checkout = $user->checkout([
            $this->priceId(),
        ], [
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
        ]);

        return [
            'redirect' => $checkout->redirect(),
            'stripe_customer_id' => $user->stripe_id,
        ];
    }
}
