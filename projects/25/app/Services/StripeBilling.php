<?php

namespace App\Services;

use App\Models\Org;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Laravel\Cashier\Checkout;

/**
 * Stripe billing through Cashier, per PRD: no recurring subscription.
 *
 * - Pilot Org: a $0 Stripe product, up to 20 pilot clients, no export, no
 *   branded report.
 * - Org License: a $1,000 one-time Stripe payment per org.
 *
 * Stripe is per-app (STRIPE_PRICE_ORG_LICENSE / STRIPE_PRICE_PILOT_ORG are this
 * app's own products). The keys in .env are placeholders until the app is
 * pointed at a real Stripe account, and checkout stays off rather than failing
 * when they are not set.
 */
class StripeBilling
{
    public const LICENSE_AMOUNT = 100000; // $1,000.00, in Stripe's cents

    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'replace_with')
            && ! str_contains($secret, 'replace_with');
    }

    public function priceId(string $plan): ?string
    {
        $priceId = match ($plan) {
            'license' => (string) config('services.stripe.price_org_license'),
            'pilot' => (string) config('services.stripe.price_pilot_org'),
            default => '',
        };

        return $priceId !== '' && ! str_contains($priceId, 'replace_with') ? $priceId : null;
    }

    /**
     * Open a one-time Stripe Checkout for the org's plan.
     *
     * @return array{redirect: RedirectResponse, session_id: string, stripe_customer_id: ?string}
     */
    public function startCheckout(User $user, Org $org, string $plan): array
    {
        $checkout = Checkout::customer($user)->create(
            [['price' => $this->priceId($plan), 'quantity' => 1]],
            [
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('billing'),
            ],
        );

        return [
            'redirect' => $checkout->redirect(),
            'session_id' => $checkout->id,
            'stripe_customer_id' => $user->stripe_id,
        ];
    }
}
