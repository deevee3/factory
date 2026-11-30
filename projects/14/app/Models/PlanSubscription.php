<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanSubscription extends Model
{
    protected $table = 'recommender_subscriptions';

    protected $fillable = [
        'user_id',
        'plan',
        'status',
        'stripe_customer_id',
        'stripe_subscription_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * The most recent plan record for a user — what the billing page shows.
     */
    public static function forUser(User $user): ?PlanSubscription
    {
        return self::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->first();
    }
}
