<?php

namespace App\Providers;

use App\Services\Billing;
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
     * Cashier handles POST /stripe/webhook itself (subscriptions, invoices).
     * This listener is UndoLedger's own per-app handling: every Stripe payload
     * updates the team plan, so the paid features — webhook intake, audit
     * export, rule overrides, team members — turn on with the subscription and
     * off when it is cancelled or expires after a failed payment.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            /*
             * Cashier dispatches the decoded Stripe payload: ['type' => ...,
             * 'data' => ['object' => ...]]. Only subscription and invoice
             * events matter for the team plan.
             */
            $payload = (array) ($event->payload ?? []);

            if ($payload === []) {
                return;
            }

            app(Billing::class)->handleWebhook($payload);
        });
    }
}
