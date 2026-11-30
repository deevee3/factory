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
     * invoices). This listener is the app's own view of the same payloads:
     * it keeps serendipity_user_settings in step with Stripe so plan gating
     * and the Billing page are accurate. A failure here is logged and never
     * changes what the user sees on the main path.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            try {
                $payload = $event->payload;
                $type = $payload['type'] ?? '';
                $object = $payload['data']['object'] ?? null;

                if (! is_array($object)) {
                    return;
                }

                $stripeCustomerId = $object['customer'] ?? null;

                if (! $stripeCustomerId) {
                    return;
                }

                $user = User::where('stripe_id', $stripeCustomerId)->first();

                if (! $user) {
                    return;
                }

                $status = $object['status'] ?? '';

                $change = match ($type) {
                    'customer.subscription.created',
                    'customer.subscription.updated' => [
                        'plan' => $status === 'active' ? 'pilot' : 'free',
                        'subscription_status' => $status === 'active' ? 'active' : 'canceled',
                    ],

                    'customer.subscription.deleted' => [
                        'plan' => 'free',
                        'subscription_status' => 'canceled',
                    ],

                    'invoice.payment_failed' => [
                        'plan' => 'free',
                        'subscription_status' => 'failed',
                    ],

                    default => null,
                };

                if ($change !== null) {
                    $user->settings()->update($change);
                }
            } catch (\Throwable $e) {
                Log::warning('Stumble Deck Stripe webhook handling failed: '.$e->getMessage());
            }
        });
    }
}
