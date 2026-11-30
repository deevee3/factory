<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanGrant extends Model
{
    protected $table = 'warmsignal_plan_grants';

    protected $fillable = [
        'user_id',
        'plan',
        'stripe_customer_id',
        'stripe_subscription_id',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The highest plan this user still has access to: team > pilot > free.
     */
    public static function activePlanFor(int $userId): string
    {
        $plans = self::where('user_id', $userId)
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->pluck('plan');

        if ($plans->contains('team')) {
            return 'team';
        }

        return $plans->contains('pilot') ? 'pilot' : 'free';
    }

    /**
     * Grant (or refresh) a plan for a user. One row per user per plan.
     */
    public static function grant(
        int $userId,
        string $plan,
        ?string $stripeCustomerId = null,
        ?string $stripeSubscriptionId = null,
        ?string $expiresAt = null
    ): PlanGrant {
        return self::updateOrCreate(
            ['user_id' => $userId, 'plan' => $plan],
            [
                'status' => 'active',
                'stripe_customer_id' => $stripeCustomerId ?? null,
                'stripe_subscription_id' => $stripeSubscriptionId ?? null,
                'expires_at' => $expiresAt,
            ]
        );
    }

    /**
     * End a plan: cancelled, refunded, or expired.
     */
    public static function revoke(int $userId, string $plan, ?string $expiresAt = null): void
    {
        self::where('user_id', $userId)
            ->where('plan', $plan)
            ->update(['status' => 'revoked', 'expires_at' => $expiresAt ?? now()]);
    }
}
