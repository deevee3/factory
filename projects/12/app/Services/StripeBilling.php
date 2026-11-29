<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Stripe billing through Cashier. SpendGate has its own Stripe products and
 * prices (STRIPE_PRICE_STARTER / STRIPE_PRICE_GROWTH / STRIPE_PRICE_ENTERPRISE
 * in .env); the keys are placeholders until the app is pointed at a real
 * Stripe account, and checkout stays off until then rather than failing.
 */
class StripeBilling
{
    /**
     * Plans per the PRD's monetization section: price and the monthly agent
     * spend the plan covers.
     */
    public const PLANS = [
        'starter' => ['name' => 'Starter', 'price' => '$99/mo', 'monthly_limit' => 10000],
        'growth' => ['name' => 'Growth', 'price' => '$299/mo', 'monthly_limit' => 50000],
        'enterprise' => ['name' => 'Enterprise', 'price' => '$499/mo', 'monthly_limit' => 100000],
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
            'starter' => (string) config('services.stripe.price_starter'),
            'growth' => (string) config('services.stripe.price_growth'),
            'enterprise' => (string) config('services.stripe.price_enterprise'),
            default => '',
        };

        return $priceId !== '' && ! str_contains($priceId, 'replace_with_') ? $priceId : null;
    }

    /**
     * Start the Stripe Checkout subscription. Returns the redirect to Stripe
     * plus whatever Stripe ids are already known; Cashier fills the
     * subscription id in when its webhook fires.
     *
     * @return array{redirect: RedirectResponse, stripe_subscription_id: ?string, stripe_customer_id: ?string}
     */
    public function startSubscription(User $user, string $plan): array
    {
        $checkout = $user->newSubscription('default', $this->priceId($plan))->checkout([
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
        ]);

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

    /**
     * Map a Stripe price id back to a SpendGate plan, so the webhook can set
     * the team's plan from the subscription Stripe reports.
     */
    public static function planForPrice(?string $priceId): ?string
    {
        if (! $priceId) {
            return null;
        }

        foreach (['starter' => 'price_starter', 'growth' => 'price_growth', 'enterprise' => 'price_enterprise'] as $plan => $key) {
            if ($priceId === (string) config('services.stripe.'.$key)) {
                return $plan;
            }
        }

        return null;
    }
}
