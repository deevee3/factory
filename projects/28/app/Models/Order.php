<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'ownpack_orders';

    protected $fillable = [
        'user_id',
        'product_id',
        'stripe_payment_intent_id',
        'stripe_order_id',
        'amount_cents',
        'status',
    ];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * The Stripe order mirror. Called from the Stripe webhook and from the
     * Checkout success page (both are keyed on the payment intent, so a
     * duplicate webhook delivery never creates a second order).
     */
    public static function recordPaid(User $user, Product $product, ?string $paymentIntentId, ?string $stripeOrderId, int $amountCents): Order
    {
        $order = static::firstOrCreate(
            ['stripe_payment_intent_id' => $paymentIntentId],
            [
                'user_id' => $user->id,
                'product_id' => $product->id,
                'stripe_order_id' => $stripeOrderId,
                'amount_cents' => $amountCents,
                'status' => 'paid',
            ]
        );

        if ($order->status !== 'paid') {
            $order->status = 'paid';
            $order->save();
        }

        return $order;
    }
}
