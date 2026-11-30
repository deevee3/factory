<?php

namespace App\Providers;

use App\Models\CareloopSubscription;
use App\Models\User;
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
     * Cashier handles its own subscription state at POST /stripe/webhook.
     * CareLoop mirrors that state into careloop_subscriptions, which is what
     * the dashboard and the free/paid limits read. This is a bypass: a sync
     * failure never changes the webhook Cashier already handled.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            $type = $event->payload['type'] ?? '';

            if (! in_array($type, [
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted',
                'invoice.payment_failed',
            ], true)) {
                return;
            }

            $object = $event->payload['data']['object'] ?? [];
            $customerId = $object['customer'] ?? null;

            if (! $customerId) {
                return;
            }

            $user = User::where('stripe_id', $customerId)->first();

            if (! $user) {
                return;
            }

            try {
                CareloopSubscription::syncForUser($user, $object['status'] ?? null);
            } catch (\Throwable $e) {
                // The plan table is a mirror; never let a mirror failure
                // decide whether the webhook succeeded.
                report($e);
            }
        });
    }
}
