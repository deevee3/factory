<?php

namespace App\Providers;

use App\Models\BillingEvent;
use App\Models\FeaturedListing;
use App\Models\User;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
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
     * Cashier handles POST /stripe/webhook itself (subscription lifecycle,
     * invoices). This app's own Stripe wiring — plan, featured listing
     * status, and the app22_billing_events log — hangs on the
     * WebhookReceived event Cashier dispatches for every payload.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            $type = $event->payload['type'] ?? '';

            if (! in_array($type, [
                'customer.subscription.created',
                'customer.subscription.deleted',
                'invoice.payment_failed',
            ], true)) {
                return;
            }

            $object = $event->payload['data']['object'] ?? [];
            $stripeCustomerId = $object['customer'] ?? null;

            if (! $stripeCustomerId) {
                return;
            }

            $user = User::where('stripe_id', $stripeCustomerId)->first();

            if (! $user) {
                return;
            }

            $subscriptionId = $type === 'invoice.payment_failed'
                ? ($object['subscription'] ?? null)
                : ($object['id'] ?? null);

            $amount = $type === 'customer.subscription.created'
                ? ($object['items']['data'][0]['price']['unit_amount'] ?? null)
                : ($object['amount'] ?? null);

            BillingEvent::create([
                'user_id' => $user->id,
                'stripe_event_type' => $type,
                'stripe_subscription_id' => $subscriptionId,
                'amount' => $amount,
                'status' => $type === 'invoice.payment_failed' ? 'failed' : ($type === 'customer.subscription.deleted' ? 'cancelled' : 'active'),
            ]);

            $listing = null;

            // The listing form tags the Checkout with its own id, so the
            // webhook knows which featured listing the payment is for.
            if (isset($object['metadata']['listing_id'])) {
                $listing = FeaturedListing::find($object['metadata']['listing_id']);
            } elseif ($subscriptionId) {
                $listing = FeaturedListing::where('stripe_subscription_id', $subscriptionId)->first();
            }

            if ($type === 'customer.subscription.created') {
                $user->update(['plan' => 'business']);

                if ($listing) {
                    $listing->update([
                        'stripe_subscription_id' => $subscriptionId,
                        'status' => $listing->datesAreValid() ? 'active' : 'inactive',
                    ]);
                }
            }

            if ($type === 'customer.subscription.deleted') {
                $user->update(['plan' => 'free']);

                if ($listing) {
                    $listing->update(['status' => 'inactive']);
                }
            }

            if ($type === 'invoice.payment_failed' && $listing) {
                $listing->update(['status' => 'failed']);
            }
        });
    }
}
