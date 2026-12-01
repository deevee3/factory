<?php

namespace App\Providers;

use App\Models\PackPurchase;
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
     * Cashier handles POST /stripe/webhook itself. This listener is Still
     * Here's own per-app handling: Stripe's one-off Checkout and refund
     * events turn into the purchase status the app shows, and that status is
     * what unlocks or revokes the pack.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            $type = $event->payload['type'] ?? '';
            $data = $event->payload['data']['object'] ?? [];

            if ($type === 'checkout.session.completed') {
                $user = User::where('stripe_id', $data['customer'] ?? null)->first();

                if (! $user) {
                    return;
                }

                $purchase = PackPurchase::where('user_id', $user->id)
                    ->where('status', PackPurchase::STATUS_PENDING)
                    ->orderBy('id', 'desc')
                    ->first();

                if (! $purchase) {
                    return;
                }

                $purchase->update([
                    'stripe_payment_intent_id' => $data['payment_intent'] ?? null,
                    'status' => PackPurchase::STATUS_PAID,
                    'purchased_at' => now(),
                ]);

                $user->update(['paid_pack' => true]);

                return;
            }

            if ($type === 'payment_intent.payment_failed') {
                $purchase = PackPurchase::where('stripe_payment_intent_id', $data['id'] ?? null)->first();

                if (! $purchase) {
                    return;
                }

                $purchase->update(['status' => PackPurchase::STATUS_FAILED]);
                $purchase->user()->update(['paid_pack' => false]);

                return;
            }

            if ($type === 'refund.created') {
                $paymentIntent = $data['payment_intent'] ?? null;
                $purchase = PackPurchase::where('stripe_payment_intent_id', $paymentIntent)->first();

                if (! $purchase) {
                    return;
                }

                $purchase->update([
                    'status' => PackPurchase::STATUS_REFUNDED,
                    'refunded_at' => now(),
                ]);

                $purchase->user()->update(['paid_pack' => false]);
            }
        });
    }
}
