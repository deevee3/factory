<?php

namespace App\Providers;

use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\PaymentFulfillment;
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
     * Cashier owns POST /stripe/webhook and verifies the Stripe signature
     * when STRIPE_WEBHOOK_SECRET is set. OwnPack's own order, license, pilot
     * and refund handling hangs off the WebhookReceived event Cashier
     * dispatches for every payload — everything is keyed on the Stripe
     * payment intent, so a replayed webhook changes nothing twice.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
            $payload = $event->payload;
            $type = $payload['type'] ?? '';
            $object = $payload['data']['object'] ?? [];

            if ($type === 'checkout.session.completed') {
                $userId = (int) ($object['metadata']['user_id'] ?? 0);
                $productId = (int) ($object['metadata']['product_id'] ?? 0);

                $user = $userId > 0 ? User::find($userId) : null;
                $product = $productId > 0 ? Product::find($productId) : null;

                if ($user && $product) {
                    PaymentFulfillment::settle(
                        $user,
                        $product,
                        $object['payment_intent'] ?? null,
                        $object['order'] ?? null,
                        (int) ($object['metadata']['amount_cents'] ?? $product->price_cents),
                        $object['metadata']['buyer_name'] ?? null,
                        $object['metadata']['buyer_email'] ?? null,
                    );
                }

                return;
            }

            if ($type === 'payment_intent.payment_failed') {
                $order = Order::where('stripe_payment_intent_id', $object['id'] ?? null)->first();

                if ($order) {
                    // Failed payment: no license, and checkout can be retried.
                    $order->status = 'failed';
                    $order->save();
                }

                return;
            }

            if ($type === 'refund.created') {
                $order = Order::where('stripe_payment_intent_id', $object['payment_intent'] ?? null)->first();

                if ($order) {
                    $order->status = 'refunded';
                    $order->save();

                    $license = License::where('user_id', $order->user_id)
                        ->where('product_id', $order->product_id)
                        ->first();

                    if ($license) {
                        $license->revoke();
                    }
                }
            }
        });
    }
}
