<?php

namespace App\Services;

use App\Models\Artifact;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Stripe billing through Cashier. Handmark has its own Stripe products:
 *
 *  - Pro Collector membership: $150/month, a Stripe Price ID in .env
 *    (STRIPE_PRICE_PRO_COLLECTOR), started with Cashier's subscription
 *    checkout and managed in the Stripe billing portal.
 *  - Artifact purchases: one-off Stripe Checkout charged at the artifact's
 *    stored price_cents, so any listed artifact can be bought without a
 *    pre-created Price ID.
 *
 * Until real keys are in .env, checkout stays off: the pages say so instead
 * of showing a button that would throw.
 */
class StripeBilling
{
    public const PLAN_PRO = 'Pro Collector — $150/month';
    public const PLAN_FREE = 'Free — browse, submit, read the public score';

    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'replace_')
            && ! str_contains($secret, 'replace_');
    }

    public function proCollectorPriceId(): ?string
    {
        $price = (string) config('services.stripe.price_pro_collector');

        return $price !== '' && ! str_contains($price, 'replace_') ? $price : null;
    }

    /**
     * Start the Pro Collector subscription in Stripe Checkout.
     */
    public function startMembership(User $user): RedirectResponse
    {
        return $user->newSubscription('default', $this->proCollectorPriceId())->checkout([
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
        ]);
    }

    /**
     * One-off Stripe Checkout for an artifact. Stripe creates the payment
     * intent when the session is built, so the order is stamped with its id
     * straight away and the webhook can find it.
     */
    public function startArtifactPurchase(User $user, Artifact $artifact, Order $order): RedirectResponse
    {
        $checkout = $user->checkoutCharge(
            (int) $artifact->price_cents,
            $artifact->title,
            1,
            [
                'success_url' => route('orders.show', $order).'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('orders.show', $order),
            ],
        );

        $paymentIntent = $checkout->session->payment_intent ?? null;

        if ($paymentIntent) {
            $order->update(['stripe_payment_intent_id' => (string) $paymentIntent]);
        }

        return $checkout->redirect();
    }

    /**
     * Stripe billing portal: manage payment methods, change the plan, cancel.
     */
    public function portal(User $user): RedirectResponse
    {
        return $user->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current period. Access stays open until the
     * period ends, then the membership row closes the paid features.
     */
    public function cancelMembership(User $user): void
    {
        $subscription = $user->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }
    }
}
