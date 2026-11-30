<?php

namespace App\Providers;

use App\Services\StripeBillingSync;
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
     * Cashier's Stripe webhook is handled by Cashier itself at
     * POST /stripe/webhook. SprintLoop's own billing state is updated here,
     * on the WebhookReceived event Cashier dispatches for every payload.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            StripeBillingSync::handle($event->payload);
        });
    }
}
