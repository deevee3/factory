<?php

namespace App\Providers;

use App\Models\FeaturedListing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Events\WebhookReceived;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Cashier verifies and handles POST /stripe/webhook itself. This listener
     * is this app's own per-app handling: it turns Stripe's subscription
     * lifecycle into the featured state the app shows, so the featured badge
     * comes from Stripe, never from a label written in a template.
     *
     * Subscriptions are named "featured-{listing id}" (one $25/mo subscription
     * per featured listing), which is how a webhook payload is matched back to
     * the local_only_featured_listings row.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            $type = $event->payload['type'] ?? '';

            if (! in_array($type, [
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted',
            ], true)) {
                return;
            }

            $data = $event->payload['data']['object'] ?? [];
            $stripeSubscriptionId = $data['id'] ?? null;
            $stripeCustomerId = $data['customer'] ?? null;
            $stripeStatus = $data['status'] ?? '';

            if (! $stripeSubscriptionId || ! $stripeCustomerId) {
                return;
            }

            $user = User::where('stripe_id', $stripeCustomerId)->first();

            if (! $user) {
                return;
            }

            // Cashier keeps the subscription record; its `type` is the name the
            // app gave the subscription when Checkout started.
            $cashierSubscription = $user->subscriptions()->where('stripe_id', $stripeSubscriptionId)->first();

            if (! $cashierSubscription) {
                return;
            }

            if (! preg_match('/^featured-(\d+)$/', (string) $cashierSubscription->type, $matches)) {
                return;
            }

            $listing = FeaturedListing::where('id', $matches[1])
                ->whereIn('business_id', $user->businesses()->pluck('id'))
                ->first();

            if (! $listing) {
                return;
            }

            $status = match ($stripeStatus) {
                'active', 'trialing' => 'active',
                'canceled', 'incomplete_expired' => 'cancelled',
                default => 'past_due', // past_due, incomplete: payment failed
            };

            $featuredUntil = isset($data['current_period_end'])
                ? Carbon::createFromTimestamp((int) $data['current_period_end'])
                : null;

            $listing->update([
                'stripe_subscription_id' => $stripeSubscriptionId,
                'status' => $status,
                'featured_until' => $featuredUntil,
            ]);

            $listing->item->update([
                'is_featured' => $status === 'active',
                'featured_story' => $listing->featured_story,
                'featured_until' => $featuredUntil,
            ]);

            $hasFeatured = FeaturedListing::whereIn('business_id', $user->businesses()->pluck('id'))
                ->where('status', 'active')
                ->exists();

            foreach ($user->businesses()->get() as $business) {
                $business->update(['status' => $hasFeatured ? 'featured' : 'free']);
            }

            $user->update(['role' => $hasFeatured ? 'business' : 'free']);
        });
    }
}
