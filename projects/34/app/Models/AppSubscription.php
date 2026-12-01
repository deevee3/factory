<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The app-side subscription record the PRD asks for (ft_subscriptions).
 * Cashier keeps its own `subscriptions` table; this one is what the app
 * shows and gates on, and it is updated by the Stripe webhook listener.
 */
class AppSubscription extends Model
{
    protected $table = 'ft_subscriptions';

    protected $fillable = [
        'user_id',
        'stripe_subscription_id',
        'stripe_customer_id',
        'status',
        'plan',
        'price_cents',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function priceLabel(): string
    {
        return '$'.number_format($this->price_cents / 100, 2).'/mo';
    }
}
