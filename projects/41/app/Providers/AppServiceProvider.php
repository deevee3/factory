<?php

namespace App\Providers;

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
     * Cashier's Stripe webhook is handled by Cashier itself at POST
     * /stripe/webhook. OwnPath's paid-access grant hangs on the
     * WebhookReceived event Cashier dispatches for every payload: a
     * successful payment intent for this app's Ownership Plan sets
     * paid_access. A failed payment changes nothing, so the free tracker
     * keeps working and Billing offers a retry.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            $type = $event->payload['type'] ?? '';

            if ($type !== 'payment_intent.succeeded') {
                return;
            }

            $userId = $event->payload['data']['object']['metadata']['ownpath_user_id'] ?? null;

            if ($userId) {
                User::where('id', $userId)->update(['paid_access' => true]);
            }
        });
    }
}
