<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Stripe billing for Rampwork.
 *
 * Rampwork sells two one-time products — the $99 exit plan and the $126
 * one-hour review — so checkout is a Stripe Checkout session in "payment"
 * mode rather than a Cashier subscription (the PRD rules out recurring plans).
 * Stripe keys and Price IDs are env-driven placeholders: until they are real,
 * checkout stays off and the billing page says so instead of failing.
 */
class StripeBilling
{
    public const PLANS = [
        'exit_plan' => ['label' => 'Exit plan', 'amount' => 99.00],
        'review' => ['label' => 'One-hour review', 'amount' => 126.00],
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
        $priceId = match ($plan) {
            'exit_plan' => (string) config('services.stripe.price_exit_plan'),
            'review' => (string) config('services.stripe.price_review'),
            default => '',
        };

        return $priceId !== '' && ! str_contains($priceId, 'replace_with_') ? $priceId : null;
    }

    /**
     * Create the Stripe Checkout session for a pending order and send the
     * user to it. Returns the redirect plus the Stripe session id, which is
     * stored as the order's stripe_order_id.
     *
     * @return array{redirect: RedirectResponse, stripe_order_id: string}
     */
    public function startCheckout(User $user, Order $order): array
    {
        $stripe = new \Stripe\StripeClient((string) config('services.stripe.secret'));

        $session = $stripe->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => [
                ['price' => $this->priceId($order->plan), 'quantity' => 1],
            ],
            'customer_email' => $user->email,
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
            'client_reference_id' => (string) $order->id,
            'metadata' => [
                'order_id' => (string) $order->id,
                'plan' => $order->plan,
            ],
        ]);

        return [
            'redirect' => redirect($session->url),
            'stripe_order_id' => $session->id,
        ];
    }
}
