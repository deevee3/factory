<?php

namespace App\Providers;

use App\Models\ExitPlan;
use App\Models\Order;
use App\Models\Profile;
use App\Models\Review;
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
     * Cashier handles POST /stripe/webhook itself. This listener is the app's
     * own handling of the one-time purchases: Stripe's Checkout session
     * completing flips exit_ramp_orders to paid (which unlocks the exit plan
     * and sets the plan status), a failed payment leaves the order pending for
     * retry, and a refund reverses the unlock and cancels the review request.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            $type = $event->payload['type'] ?? '';
            $data = $event->payload['data']['object'] ?? [];

            $orderId = $data['metadata']['order_id'] ?? $data['client_reference_id'] ?? null;

            if (! $orderId) {
                return;
            }

            $order = Order::find($orderId);

            if (! $order) {
                return;
            }

            match ($type) {
                'checkout.session.completed' => $this->handleCheckoutCompleted($order, $data),
                'payment_intent.payment_failed' => $order->update(['status' => 'failed']),
                'charge.refunded' => $this->handleRefund($order),
                default => null,
            };
        });
    }

    private function handleCheckoutCompleted(Order $order, array $data): void
    {
        $status = ($data['payment_status'] ?? '') === 'paid' ? 'paid' : 'pending';

        $order->update(['status' => $status]);

        if ($status !== 'paid') {
            return;
        }

        $user = $order->user;

        if ($order->plan === 'exit_plan') {
            $plan = ExitPlan::latestForUser($user);

            if ($plan && ! $plan->isUnlocked()) {
                $plan->unlock();
            }
        }

        Profile::updateOrCreate(
            ['workos_user_id' => $user->workos_id],
            ['plan_status' => $order->plan === 'review' ? 'review' : 'exit_plan']
        );
    }

    private function handleRefund(Order $order): void
    {
        if ($order->status !== 'paid') {
            return;
        }

        $order->update(['status' => 'refunded']);

        $user = $order->user;

        if ($order->plan === 'exit_plan') {
            $plan = ExitPlan::latestForUser($user);

            if ($plan) {
                $plan->update(['status' => 'draft', 'unlocked_at' => null]);
            }
        }

        foreach ($order->reviews as $review) {
            $review->update(['status' => 'cancelled']);
        }

        Profile::updateOrCreate(
            ['workos_user_id' => $user->workos_id],
            ['plan_status' => Order::paidFor($user, 'review') ? 'review' : 'free']
        );
    }
}
