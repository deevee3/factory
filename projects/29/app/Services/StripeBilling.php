<?php

namespace App\Services;

use App\Models\FeaturedListing;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Stripe billing through Cashier. OnlyHere Cincinnati sells one plan: the
 * Featured Listing at $25/mo per listing, with this app's own Stripe products
 * and prices (STRIPE_PRICE_FEATURED_LISTING in .env). One subscription per
 * featured listing, named "featured-{listing id}".
 *
 * Placeholder keys keep checkout off instead of failing: the billing page
 * says what is missing.
 */
class StripeBilling
{
    public const FEATURED_LISTING_PRICE = '$25/mo per listing';

    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'replace_with');
    }

    public function featuredPriceId(): ?string
    {
        $priceId = (string) config('services.stripe.price_featured_listing');

        return $priceId !== '' && ! str_contains($priceId, 'replace_with') ? $priceId : null;
    }

    /**
     * Start the Stripe Checkout subscription for one featured listing.
     *
     * @return array{redirect: RedirectResponse, stripe_subscription_id: ?string, stripe_customer_id: ?string}
     */
    public function startSubscription(User $user, FeaturedListing $listing): array
    {
        $checkout = $user
            ->newSubscription('featured-'.$listing->id, $this->featuredPriceId())
            ->checkout([
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
            ]);

        return [
            'redirect' => $checkout,
            'stripe_subscription_id' => null,
            'stripe_customer_id' => $user->stripe_id,
        ];
    }

    /**
     * Cancel at the end of the current billing period (Cashier's `cancel`
     * sets cancel_at_period_end and records ends_at). Returns the date the
     * featured placement actually ends, or null when there is no subscription.
     */
    public function cancel(User $user, FeaturedListing $listing): ?\DateTimeInterface
    {
        $subscription = $user->subscription('featured-'.$listing->id);

        if (! $subscription) {
            return null;
        }

        $subscription->cancel();

        return $subscription->ends_at;
    }
}
