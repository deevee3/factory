<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
/**
 * Hookline Review's own Stripe products and prices, read from env. The app
 * never hard-codes a price or a key: placeholder values keep checkout off and
 * the billing page says so instead of failing.
 */
class StripeBilling
{
    public const PLANS = ['standard', 'premium'];

    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'replace_with_')
            && ! str_contains($secret, 'replace_with_')
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'your_');
    }

    /**
     * The Stripe Price ID for a plan, or null when it is still a placeholder.
     */
    public function priceId(string $plan): ?string
    {
        $priceId = (string) config('services.stripe.price_'.strtolower($plan));

        if ($priceId === '' || str_contains($priceId, 'replace_with_') || str_contains($priceId, 'your_')) {
            return null;
        }

        return $priceId;
    }

    public function productId(string $plan): ?string
    {
        $productId = (string) config('services.stripe.product_'.strtolower($plan));

        if ($productId === '' || str_contains($productId, 'replace_with_') || str_contains($productId, 'your_')) {
            return null;
        }

        return $productId;
    }

    /**
     * Price in cents. Env (via hookline_stripe_prices) is the source of truth;
     * config('theme.plans') is the fallback the pages display.
     */
    public function amount(string $plan): int
    {
        $stored = \App\Models\StripePrice::where('plan', strtolower($plan))
            ->where('active', true)
            ->value('amount');

        if ($stored !== null) {
            return (int) $stored;
        }

        return (int) (config('theme.plans')[strtolower($plan)]['amount'] ?? 0);
    }

    public function label(string $plan): string
    {
        return config('theme.plans')[strtolower($plan)]['label'] ?? ucfirst($plan).' review';
    }

    /**
     * Open Stripe Checkout for this app's plan through Cashier. The payment is
     * recorded as pending here; it only becomes a paid, human-reviewed
     * deliverable when Stripe posts the webhook.
     */
    public function checkout(User $user, string $plan, string $successUrl, string $cancelUrl): RedirectResponse
    {
        return $user->newSubscription('default', $this->priceId($plan))
            ->checkout([
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ]);
    }
}
