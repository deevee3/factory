<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The app's plan record for a user, mirrored from Stripe so pages can say
 * plainly what the account can do: Free, or Pro Collector.
 */
class Membership extends Model
{
    public const PLAN_FREE = 'free';
    public const PLAN_PRO = 'pro_collector';

    public const STATUS_FREE = 'free';
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_FAILED = 'failed';

    protected $table = 'human_artifacts_subscriptions';

    protected $fillable = [
        'user_id',
        'stripe_subscription_id',
        'plan',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function planLabel(): string
    {
        return $this->plan === self::PLAN_PRO ? 'Pro Collector' : 'Free';
    }
}
