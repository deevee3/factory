<?php

namespace App\Providers;

use App\Models\AppSubscription;
use App\Models\BillingPlan;
use App\Models\StripeEvent;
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
     * Cashier handles POST /stripe/webhook (signature verification and its
     * own subscription tables). PlainPage listens on the same stream to
     * keep its own audit trail in am_stripe_events and its own plan state
     * in am_subscriptions, as the PRD requires.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            $this->recordStripeEvent($event->payload);
        });
    }

    /**
     * Store every Stripe event, and update the app's plan state for the
     * events that change it: purchase, failure, refund, cancellation.
     */
    protected function recordStripeEvent(array $payload): void
    {
        $type = (string) ($payload['type'] ?? '');
        $metadata = $payload['data']['object']['metadata'] ?? [];

        $userId = isset($metadata['user_id']) ? (int) $metadata['user_id'] : null;
        $planId = isset($metadata['plan_id']) ? (int) $metadata['plan_id'] : null;

        if ($planId === null && ! empty($metadata['price_id'])) {
            $planId = BillingPlan::where('stripe_price_id', $metadata['price_id'])->value('id');
        }

        $status = match ($type) {
            'checkout.session.completed', 'payment_intent.succeeded', 'invoice.payment_succeeded',
            'customer.subscription.created', 'customer.subscription.updated' => 'active',
            'payment_intent.payment_failed', 'invoice.payment_failed' => 'failed',
            'customer.subscription.deleted', 'charge.refunded', 'payment_intent.refunded' => 'cancelled',
            default => 'received',
        };

        StripeEvent::create([
            'event_type' => $type,
            'stripe_event_id' => (string) ($payload['id'] ?? ''),
            'user_id' => $userId,
            'plan_id' => $planId,
            'status' => $status,
            'received_at' => now(),
        ]);

        if ($userId === null) {
            return;
        }

        if (in_array($status, ['active', 'failed', 'cancelled'], true)) {
            $subscription = AppSubscription::where('user_id', $userId)->latest('id')->first();

            AppSubscription::updateOrCreate(
                ['user_id' => $userId],
                [
                    'plan_id' => $planId ?? ($subscription?->plan_id),
                    'stripe_payment_id' => (string) ($payload['data']['object']['payment_intent']
                        ?? $payload['data']['object']['id'] ?? $subscription?->stripe_payment_id),
                    'stripe_subscription_id' => (string) ($payload['data']['object']['id']
                        ?? $subscription?->stripe_subscription_id),
                    'status' => $status,
                    'started_at' => $status === 'active' ? now() : $subscription?->started_at,
                    'cancelled_at' => $status === 'cancelled' ? now() : $subscription?->cancelled_at,
                    'last_payment_at' => $status === 'active' ? now() : $subscription?->last_payment_at,
                ],
            );

            $user = User::find($userId);

            if ($user) {
                $user->settings()->update(['billing_status' => $status]);
            }
        }
    }
}
