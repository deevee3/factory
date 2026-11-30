<?php

namespace App\Providers;

use App\Services\StripeWebhook;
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
     * Cashier handles POST /stripe/webhook itself and keeps its own
     * subscription records. This listener is HoldKeeper's own per-app
     * handling: it turns Stripe events into rows in hold_agent_payments,
     * credits on hold_agent_users, and entries in the hold_agent_events
     * audit trail — and queues the user's first ready task once credits
     * exist.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            (new StripeWebhook())->handle($event->payload);
        });
    }
}
