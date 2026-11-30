<?php

namespace App\Providers;

use App\Services\StripeBilling;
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
     * Cashier handles POST /stripe/webhook itself. This listener is Dock
     * Decision's own per-app handling: every Stripe subscription event is
     * written to lobster_billing_events and turns into the plan_status the app
     * reads — paid on an active subscription, grace while a cancelled or failed
     * payment runs out (PRD: paid features stay until the billing period ends,
     * or 7 days after a failed charge).
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            (new StripeBilling())->handleWebhook($event->payload);
        });
    }
}
