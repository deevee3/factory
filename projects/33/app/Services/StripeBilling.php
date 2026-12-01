<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Review;
use App\Models\ReviewSlot;
use App\Models\Setting;
use App\Models\User;
use Laravel\Cashier\Payment;

/**
 * ToolRank's Stripe billing. The app has its OWN Stripe products — the $19
 * Template Pack and the $126 Rate Review, both one-time charges — configured
 * through STRIPE_* and STRIPE_PRICE_* env vars.
 *
 * Checkout never fails when the keys are still placeholders: the order is not
 * created and the page says what is missing, exactly like the starter kit.
 */
class StripeBilling
{
    public const PRODUCTS = [
        'template_pack' => [
            'label' => 'Template Pack',
            'amount' => 19.00,
            'blurb' => 'The freelancer pricing proposal template, plus the rate worksheet.',
        ],
        'rate_review' => [
            'label' => 'Rate Review',
            'amount' => 126.00,
            'blurb' => 'One hour of your rate, reviewed line by line.',
        ],
    ];

    /**
     * Real Stripe keys are in place. The .env.example placeholders are not
     * keys, so checkout stays off until they are replaced.
     */
    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'replace_with_')
            && ! str_contains($secret, 'replace_with_');
    }

    public function priceId(string $product): ?string
    {
        $priceId = match ($product) {
            'template_pack' => (string) config('services.stripe.price_template_pack'),
            'rate_review' => (string) config('services.stripe.price_rate_review'),
            default => '',
        };

        return $priceId !== '' && ! str_contains($priceId, 'replace_with_') ? $priceId : null;
    }

    /**
     * Open Stripe Checkout for one of ToolRank's products and record the order
     * as pending. Payment arrives through the webhook; only a paid order
     * grants access.
     *
     * @return array{order: Order, redirect: mixed, error: ?string}
     */
    public function startCheckout(User $user, string $product, ?ReviewSlot $slot = null): array
    {
        $productInfo = self::PRODUCTS[$product] ?? null;

        if (! $productInfo) {
            return ['order' => null, 'redirect' => null, 'error' => 'Unknown product: '.$product];
        }

        // No order without real keys: a pending order that can never be paid
        // would sit in the billing history and lock the template pack.
        if (! $this->isConfigured()) {
            return [
                'order' => null,
                'redirect' => null,
                'error' => 'Stripe is not set up yet. Add STRIPE_KEY, STRIPE_SECRET and the product Price IDs to .env, then try again.',
            ];
        }

        $priceId = $this->priceId($product);

        if (! $priceId) {
            return [
                'order' => null,
                'redirect' => null,
                'error' => 'No Stripe Price ID is configured for the '.($product === 'template_pack' ? 'Template Pack (STRIPE_PRICE_TEMPLATE_PACK)' : 'Rate Review (STRIPE_PRICE_RATE_REVIEW)').'.',
            ];
        }

        $order = Order::create([
            'user_id' => $user->id,
            'product' => $product,
            'slot_id' => $slot ? $slot->id : null,
            'amount' => $productInfo['amount'],
            'status' => Order::STATUS_PENDING,
        ]);

        if ($slot) {
            // Reserve the slot while checkout is open. A failed or cancelled
            // order frees it again, so two people cannot book the same hour.
            $slot->update(['status' => ReviewSlot::STATUS_BOOKED]);
        }

        $checkout = $user->checkout($priceId, [
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
            'metadata' => [
                'order_id' => (string) $order->id,
                'product' => $product,
                'slot_id' => $slot ? (string) $slot->id : '',
            ],
        ]);

        return ['order' => $order, 'redirect' => $checkout, 'error' => null];
    }

    /**
     * ToolRank's own handling of the Stripe webhook events the PRD names:
     * checkout.completed / payment_intent.succeeded (paid), payment_intent
     * .payment_failed (failed), refund.created (cancelled). Cashier still
     * verifies the signature at POST /stripe/webhook; this is the app-side
     * listener for the event Cashier dispatches.
     */
    public function handleWebhook(array $payload): void
    {
        $type = (string) ($payload['type'] ?? '');
        $object = $payload['data']['object'] ?? [];

        switch ($type) {
            case 'checkout.completed':
            case 'checkout.session.completed':
            case 'payment_intent.succeeded':
                $order = $this->findOrder($object);

                if (! $order) {
                    return;
                }

                $paymentId = $object['payment_intent'] ?? ($object['id'] ?? null);

                $order->update([
                    'stripe_order_id' => $paymentId ?: $order->stripe_order_id,
                    'status' => Order::STATUS_PAID,
                ]);

                $this->grantAccess($order);

                return;

            case 'payment_intent.payment_failed':
                $order = $this->findOrder($object);

                if ($order) {
                    $order->update(['status' => Order::STATUS_FAILED]);
                    $this->freeSlot($order);
                }

                return;

            case 'refund.created':
                $paymentId = $object['payment_intent'] ?? null;
                $order = $paymentId ? Order::where('stripe_order_id', $paymentId)->first() : null;

                if ($order) {
                    $this->withdrawAccess($order);
                }

                return;
        }
    }

    /**
     * Cancel a pending or paid rate review: refund the charge and free the slot.
     */
    public function cancelOrder(Order $order): void
    {
        if ($order->isPaid() && $order->stripe_order_id && $this->isConfigured()) {
            // Stripe issues the refund; the refund.created webhook marks the
            // order cancelled as well.
            Payment::find($order->stripe_order_id)->refund();
        }

        $this->withdrawAccess($order);
    }

    private function findOrder(array $object): ?Order
    {
        $metadata = $object['metadata'] ?? [];

        if (! empty($metadata['order_id'])) {
            $order = Order::find((int) $metadata['order_id']);

            if ($order) {
                return $order;
            }
        }

        $paymentId = $object['payment_intent'] ?? ($object['id'] ?? null);

        return $paymentId ? Order::where('stripe_order_id', $paymentId)->first() : null;
    }

    /**
     * A paid order is what unlocks the product: the template pack downloads,
     * and the rate review booking that shows up in the queue.
     */
    private function grantAccess(Order $order): void
    {
        if ($order->product === 'template_pack') {
            Setting::set('template_pack_unlocked', 'true');

            return;
        }

        if ($order->product !== 'rate_review' || Review::where('order_id', $order->id)->exists()) {
            return;
        }

        $slot = $order->slot_id ? ReviewSlot::find($order->slot_id) : ReviewSlot::open()->first();

        if (! $slot) {
            return;
        }

        Review::create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'slot_id' => $slot->id,
            'status' => Review::STATUS_PENDING,
        ]);

        $slot->update(['status' => ReviewSlot::STATUS_BOOKED]);
    }

    private function freeSlot(Order $order): void
    {
        $slot = $order->slot_id ? ReviewSlot::find($order->slot_id) : null;

        if ($slot && ! Review::where('order_id', $order->id)->exists()) {
            $slot->update(['status' => ReviewSlot::STATUS_OPEN]);
        }
    }

    private function withdrawAccess(Order $order): void
    {
        $order->update(['status' => Order::STATUS_CANCELLED]);

        $review = Review::where('order_id', $order->id)->first();

        if ($review) {
            $review->update(['status' => Review::STATUS_CANCELLED]);

            $slot = ReviewSlot::find($review->slot_id);

            if ($slot) {
                $slot->update(['status' => ReviewSlot::STATUS_OPEN]);
            }
        }
    }
}
