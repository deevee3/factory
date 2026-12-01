<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Events\WebhookReceived;

class AppServiceProvider extends ServiceProvider
{
    /**
     * config key => plan name, for this app's Stripe prices.
     */
    private const PLAN_PRICES = [
        'services.stripe.price_starter' => 'starter',
        'services.stripe.price_full' => 'full',
        'services.stripe.price_sprint' => 'sprint',
    ];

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
     * invoices). AdLoop's own plan bookkeeping hangs on the WebhookReceived
     * event Cashier dispatches for every payload: the Stripe price on the
     * subscription decides which plan limits apply.
     *
     * This is a bypass path: if the plan sync fails, the webhook itself has
     * still been handled and logged, and the delivery is not affected.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            $payload = $event->payload;
            $type = $payload['type'] ?? '';

            if (! str_starts_with($type, 'customer.subscription.')) {
                return;
            }

            try {
                $object = $payload['data']['object'] ?? [];

                $customer = $object['customer'] ?? null;
                $stripeCustomerId = is_array($customer) ? ($customer['id'] ?? null) : $customer;

                if (! $stripeCustomerId) {
                    return;
                }

                $user = User::where('stripe_id', $stripeCustomerId)->first();

                if (! $user) {
                    return;
                }

                if ($type === 'customer.subscription.deleted') {
                    $user->update(['plan' => 'free']);

                    return;
                }

                $priceId = $object['items']['data'][0]['price']['id'] ?? null;

                foreach (self::PLAN_PRICES as $configKey => $plan) {
                    if ($priceId && config($configKey) === $priceId) {
                        $user->update(['plan' => $plan, 'pilot_status' => 'paid']);

                        return;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('AdLoop plan sync from Stripe webhook failed: '.$e->getMessage());
            }
        });
    }
}
