<?php

namespace App\Providers;

use App\Models\Artifact;
use App\Models\Membership;
use App\Models\Order;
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
     * Cashier verifies and handles POST /stripe/webhook itself (subscription
     * lifecycle, invoices). This listener is Handmark's own per-app handling
     * on the WebhookReceived event Cashier dispatches for every payload: it
     * turns Stripe's payment intents into the order status the app shows
     * (pending → paid / failed / refunded, certificate issued on paid), and
     * Stripe's subscription status into the plan the account actually has.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            $type = $event->payload['type'] ?? '';
            $object = $event->payload['data']['object'] ?? [];

            match ($type) {
                'payment_intent.succeeded' => self::markOrderPaid($object),
                'payment_intent.payment_failed' => self::markOrderFailed($object),
                'refund.created' => self::markOrderRefunded($object),
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted' => self::syncMembership($object),
                default => null,
            };
        });
    }

    private static function markOrderPaid(array $object): void
    {
        $intentId = $object['id'] ?? null;

        if (! $intentId) {
            return;
        }

        $order = Order::where('stripe_payment_intent_id', $intentId)->first();

        if (! $order) {
            return;
        }

        $order->update(['status' => Order::STATUS_PAID]);

        if ($order->artifact && $order->artifact->status !== Artifact::STATUS_SOLD) {
            $order->artifact->update(['status' => Artifact::STATUS_SOLD]);
        }

        $order->issueCertificate();
    }

    private static function markOrderFailed(array $object): void
    {
        $intentId = $object['id'] ?? null;

        if (! $intentId) {
            return;
        }

        $order = Order::where('stripe_payment_intent_id', $intentId)->first();

        if ($order) {
            $order->update(['status' => Order::STATUS_FAILED]);
        }
    }

    /**
     * A refund closes the order but the certificate stays visible.
     */
    private static function markOrderRefunded(array $object): void
    {
        $intentId = $object['payment_intent'] ?? null;

        if (! $intentId) {
            return;
        }

        $order = Order::where('stripe_payment_intent_id', $intentId)->first();

        if ($order) {
            $order->update(['status' => Order::STATUS_REFUNDED]);
        }
    }

    private static function syncMembership(array $object): void
    {
        $stripeSubscriptionId = $object['id'] ?? null;
        $stripeCustomerId = $object['customer'] ?? null;
        $stripeStatus = $object['status'] ?? '';

        if (! $stripeSubscriptionId || ! $stripeCustomerId) {
            return;
        }

        $user = User::where('stripe_id', $stripeCustomerId)->first();

        if (! $user) {
            return;
        }

        $status = match ($stripeStatus) {
            'active', 'trialing' => Membership::STATUS_ACTIVE,
            'canceled', 'incomplete_expired' => Membership::STATUS_CANCELED,
            default => Membership::STATUS_FAILED,
        };

        Membership::updateOrCreate(
            ['user_id' => $user->id],
            [
                'stripe_subscription_id' => $stripeSubscriptionId,
                // Cancelled or failed Stripe subscriptions close the paid
                // features: the account goes back to the free plan.
                'plan' => $status === Membership::STATUS_ACTIVE ? Membership::PLAN_PRO : Membership::PLAN_FREE,
                'status' => $status,
            ],
        );
    }
}
