<?php

namespace App\Providers;

use App\Services\StripeBilling;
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
     * Cashier verifies and handles Stripe's webhook POST to /stripe/webhook
     * itself; this listener is the per-app part: it keeps
     * recommender_subscriptions, recommender_access_grants and
     * recommender_invoices in step with the subscription lifecycle. A failure
     * here is logged, never allowed to break the webhook response.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            (new StripeBilling())->recordStripeEvent($event->payload);
        });
    }
}
