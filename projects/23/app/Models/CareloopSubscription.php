<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Cashier\Subscription;

class CareloopSubscription extends Model
{
    /**
     * The app-facing plan state CareLoop reads to unlock features.
     */
    protected $table = 'careloop_subscriptions';

    protected $fillable = [
        'user_id',
        'stripe_subscription_id',
        'stripe_customer_id',
        'plan',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isEffective(): bool
    {
        return in_array($this->status, ['active', 'trialing'], true);
    }

    /**
     * Mirror the user's Stripe state into careloop_subscriptions. Called on
     * subscribe, cancel, and from the Stripe webhook in AppServiceProvider.
     * $stripeStatus is the status Stripe just reported in a webhook payload;
     * without it, the status Cashier stored is used.
     */
    public static function syncForUser(User $user, ?string $stripeStatus = null): CareloopSubscription
    {
        $subscription = $user->subscription('default');

        if (! $subscription) {
            return self::firstOrCreate(
                ['user_id' => $user->id],
                ['plan' => 'free', 'status' => 'none'],
            );
        }

        $familyPrice = (string) config('services.stripe.price_family');
        $plan = $subscription->stripe_price === $familyPrice ? 'family' : 'setup';

        // Cashier marks a cancelled subscription with ends_at rather than a new
        // stripe_status, so the effective state comes from both.
        $status = $subscription->canceled()
            ? 'canceled'
            : ($stripeStatus ?? $subscription->stripe_status);

        return self::updateOrCreate(
            ['user_id' => $user->id],
            [
                'stripe_subscription_id' => $subscription->stripe_id,
                'stripe_customer_id' => $user->stripe_id,
                'plan' => $plan,
                'status' => $status,
            ],
        );
    }
}
