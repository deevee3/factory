<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use App\Models\PilotSignup;
use App\Models\Product;
use App\Models\User;

/**
 * The core OwnPack loop, in one place: a Stripe charge becomes an order
 * mirror, a license (with a tokenized, expiring download link), and — for
 * the pilot product — a pilot signup. Both the Stripe webhook and the
 * Checkout success page call it, keyed on the payment intent, so the same
 * charge never creates two orders or two licenses.
 */
class PaymentFulfillment
{
    public static function settle(User $user, Product $product, ?string $paymentIntentId, ?string $stripeOrderId, int $amountCents, ?string $buyerName = null, ?string $buyerEmail = null): Order
    {
        $order = Order::recordPaid($user, $product, $paymentIntentId, $stripeOrderId, $amountCents);

        if ($product->kind === 'pilot') {
            PilotSignup::record(
                $user->id,
                $buyerName ?: $user->name,
                $buyerEmail ?: $user->email,
                $amountCents,
                $paymentIntentId,
                'paid'
            );
        }

        License::issue($user, $product, $user->id);

        return $order;
    }
}
