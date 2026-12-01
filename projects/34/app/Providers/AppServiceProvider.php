<?php

namespace App\Providers;

use App\Models\AppSubscription;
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
     * Cashier handles POST /stripe/webhook itself. This listener is Clear
     * Plate's own per-app handling: Stripe's subscription lifecycle updates
     * ft_subscriptions.status and ft_users.plan_status, which is what the
     * feature gating checks.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            $type = $event->payload['type'] ?? '';

            if (! in_array($type, [
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted',
            ], true)) {
                return;
            }

            $data = $event->payload['data']['object'] ?? [];
            $stripeSubscriptionId = $data['id'] ?? null;
            $stripeCustomerId = $data['customer'] ?? null;
            $stripeStatus = $data['status'] ?? '';

            if (! $stripeCustomerId) {
                return;
            }

            $user = User::where('stripe_id', $stripeCustomerId)->first();

            if (! $user) {
                return;
            }

            $status = match ($stripeStatus) {
                'active', 'trialing' => 'active',
                'canceled', 'incomplete_expired' => 'cancelled',
                default => 'failed',
            };

            // Match the record this customer is paying for; a 'pending' row
            // created at Checkout time has no Stripe id yet, so it is the one
            // the webhook fills in.
            $subscription = AppSubscription::where('user_id', $user->id)
                ->where('status', '!=', 'cancelled')
                ->orderBy('created_at', 'desc')
                ->first();

            if (! $subscription) {
                $subscription = AppSubscription::create([
                    'user_id' => $user->id,
                    'plan' => 'pilot',
                    'price_cents' => 900,
                ]);
            }

            $subscription->update([
                'stripe_subscription_id' => $stripeSubscriptionId ?? $subscription->stripe_subscription_id,
                'stripe_customer_id' => $stripeCustomerId,
                'status' => $status,
                'started_at' => $subscription->started_at ?? now(),
                'ended_at' => $status === 'cancelled' ? now() : $subscription->ended_at,
            ]);

            $user->update(['plan_status' => $status === 'active' ? 'paid' : 'free']);
        });
    }
}
