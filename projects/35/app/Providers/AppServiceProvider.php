<?php

namespace App\Providers;

use App\Models\FeaturedListing;
use App\Models\Venue;
use App\Models\VenueSubscription;
use App\Models\WebhookEvent;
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
     * Boot application services.
     *
     * Stripe webhooks arrive at the Cashier route POST /stripe/webhook. In
     * Cashier 28 the controller verifies the signature (when
     * config('cashier.webhook.secret') is set) and dispatches WebhookReceived
     * with the decoded payload — verified against the installed
     * vendor/laravel/cashier source. This listener is the single place that
     * writes subscription status and the featured badge, so the two can never
     * disagree (PRD: webhook updates status and badge together).
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            $this->handleStripeEvent($event->payload);
        });
    }

    private function handleStripeEvent(array $payload): void
    {
        $type = (string) ($payload['type'] ?? '');
        $object = $payload['data']['object'] ?? [];

        if ($object === []) {
            return;
        }

        // Duplicate deliveries are ignored (PRD failure mode: "Duplicate event
        // ignored (already processed)").
        if (! WebhookEvent::record((string) ($payload['id'] ?? ''), $type, $object)) {
            return;
        }

        switch ($type) {
            case 'checkout.session.completed':
                $subscriptionId = (string) ($object['subscription'] ?? '');
                $venue = $this->venueFromMetadata($object);

                if ($venue && $subscriptionId !== '') {
                    $this->applySubscriptionStatus($venue, $subscriptionId, 'active');
                }
                break;

            case 'customer.subscription.created':
            case 'customer.subscription.updated':
                $this->applySubscriptionStatus(
                    $this->venueFromMetadata($object),
                    (string) ($object['id'] ?? ''),
                    (string) ($object['status'] ?? 'active'),
                );
                break;

            case 'customer.subscription.deleted':
                $this->applySubscriptionStatus(
                    $this->venueFromMetadata($object),
                    (string) ($object['id'] ?? ''),
                    'canceled',
                );
                break;

            case 'invoice.payment_failed':
                $subscription = VenueSubscription::where('stripe_subscription_id', (string) ($object['subscription'] ?? ''))->first();

                if (! $subscription && ($object['customer'] ?? '') !== '') {
                    $subscription = VenueSubscription::where('stripe_customer_id', (string) $object['customer'])
                        ->latest('id')
                        ->first();
                }

                if ($subscription) {
                    $subscription->update(['status' => 'past_due']);
                }
                break;

            default:
                // Other Stripe events are recorded and ignored.
                break;
        }
    }

    /**
     * Resolve the venue from Stripe metadata, falling back to the customer email.
     */
    private function venueFromMetadata(array $object): ?Venue
    {
        $venueId = (int) ($object['metadata']['venue_id'] ?? 0);

        if ($venueId > 0) {
            $venue = Venue::find($venueId);

            if ($venue) {
                return $venue;
            }
        }

        $email = (string) ($object['email'] ?? '');

        return $email !== '' ? Venue::where('email', $email)->first() : null;
    }

    /**
     * Write the subscription status and the featured badge together.
     */
    private function applySubscriptionStatus(?Venue $venue, string $subscriptionId, string $status): void
    {
        if (! $venue) {
            logger.warn('Third Place Commons webhook: no venue found for Stripe subscription '.$subscriptionId);

            return;
        }

        if ($subscriptionId === '') {
            return;
        }

        $subscription = VenueSubscription::where('stripe_subscription_id', $subscriptionId)->first();

        if (! $subscription) {
            $subscription = VenueSubscription::create([
                'venue_id' => $venue->id,
                'stripe_subscription_id' => $subscriptionId,
                'plan' => 'featured',
                'status' => $status,
                'price_cents' => (int) config('thirdplace.plans.featured.price_cents'),
            ]);
        } else {
            $subscription->update(['status' => $status]);
        }

        $paid = $subscription->countsAsPaid();

        foreach ($subscription->featuredListings()->get() as $listing) {
            $listing->update([
                'status' => $paid ? 'active' : 'inactive',
                'ends_at' => $paid ? null : now(),
            ]);
        }

        $place = $venue->place;

        if ($place) {
            FeaturedListing::updateOrCreate(
                ['place_id' => $place->id, 'venue_id' => $venue->id],
                [
                    'subscription_id' => $subscription->id,
                    'weekly_line' => $place->weekly_line,
                    'status' => $paid ? 'active' : 'inactive',
                    'starts_at' => $paid ? now() : null,
                    'ends_at' => $paid ? null : now(),
                ]
            );

            $place->update(['featured' => $paid]);
        }
    }
}
