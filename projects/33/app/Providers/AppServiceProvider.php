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
     * Bootstrap application services.
     *
     * Cashier verifies the signature at POST /stripe/webhook and dispatches
     * every payload as WebhookReceived. This is ToolRank's own handling of
     * the events the PRD names: checkout.completed / payment_intent.succeeded
     * (paid → grant access), payment_intent.payment_failed (failed → no
     * access), and refund.created (cancelled → withdraw the booking).
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            (new StripeBilling)->handleWebhook($event->payload);
        });
    }
}
