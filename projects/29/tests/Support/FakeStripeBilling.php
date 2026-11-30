<?php

namespace Tests\Support;

use App\Models\FeaturedListing;
use App\Models\User;
use App\Services\StripeBilling;

/**
 * Test double for the Stripe adapter: exercises the subscribe → webhook →
 * cancel lifecycle without any network call. The app never uses this class.
 */
class FakeStripeBilling extends StripeBilling
{
    public function isConfigured(): bool
    {
        return true;
    }

    public function featuredPriceId(): ?string
    {
        return 'price_mock_featured_listing';
    }

    public function startSubscription(User $user, FeaturedListing $listing): array
    {
        // Cashier creates the Stripe customer and the subscription record here;
        // the double records them locally so the webhook listener can find the
        // listing by the subscription name "featured-{id}".
        $user->stripe_id = 'cus_mock_'.$user->id;
        $user->save();

        $user->subscriptions()->create([
            'type' => 'featured-'.$listing->id,
            'stripe_id' => 'sub_mock_'.$listing->id,
            'stripe_status' => 'active',
            'stripe_price' => 'price_mock_featured_listing',
        ]);

        return [
            'redirect' => redirect('/billing'),
            'stripe_subscription_id' => 'sub_mock_'.$listing->id,
            'stripe_customer_id' => 'cus_mock_'.$user->id,
        ];
    }

    public function cancel(User $user, FeaturedListing $listing): ?\DateTimeInterface
    {
        $subscription = $user->subscription('featured-'.$listing->id);

        if (! $subscription) {
            return null;
        }

        // Stripe cancels at the end of the current period; the double records
        // that period end the same way Cashier does.
        $subscription->ends_at = now()->addDays(30);
        $subscription->save();

        return $subscription->ends_at;
    }
}
