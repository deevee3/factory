<?php

namespace Tests\Support;

use App\Models\Order;
use App\Models\Review;
use App\Models\ReviewSlot;
use App\Models\User;
use App\Services\StripeBilling;

/**
 * Test double for the Stripe adapter: exercises ToolRank's order, access and
 * booking logic without any network call. The app never uses this class.
 */
class FakeStripeBilling extends StripeBilling
{
    public function isConfigured(): bool
    {
        return true;
    }

    public function priceId(string $product): ?string
    {
        return 'price_mock_'.$product;
    }

    /**
     * Same shape as the real adapter, but Cashier's live Checkout is replaced
     * by a local redirect. The order is still created as pending, exactly as
     * the real flow does before Stripe confirms the payment.
     */
    public function startCheckout(User $user, string $product, ?ReviewSlot $slot = null): array
    {
        $order = Order::create([
            'user_id' => $user->id,
            'product' => $product,
            'slot_id' => $slot ? $slot->id : null,
            'amount' => StripeBilling::PRODUCTS[$product]['amount'],
            'status' => Order::STATUS_PENDING,
        ]);

        if ($slot) {
            $slot->update(['status' => ReviewSlot::STATUS_BOOKED]);
        }

        return [
            'order' => $order,
            'redirect' => redirect('/checkout/success'),
            'error' => null,
        ];
    }

    /**
     * Stripe would issue the refund; the double only performs the local
     * cancellation so the test can assert the access is withdrawn.
     */
    public function cancelOrder(Order $order): void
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
