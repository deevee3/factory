<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stripe subscription state for this app, written by the Cashier webhook
 * listener (AppServiceProvider) so the Billing page and the plan limits read
 * one source of truth.
 */
class BillingSubscription extends Model
{
    protected $table = 'afterthought_billing_subscriptions';

    protected $fillable = [
        'user_id',
        'stripe_customer_id',
        'stripe_subscription_id',
        'plan',
        'status',
        'current_period_end',
    ];

    protected function casts(): array
    {
        return [
            'current_period_end' => 'datetime',
        ];
    }

    public static function forUser(User $user): BillingSubscription
    {
        return BillingSubscription::firstOrCreate(
            ['user_id' => $user->id],
            ['plan' => 'free', 'status' => 'none'],
        );
    }
}
