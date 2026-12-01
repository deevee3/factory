<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanAccess extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_plan_access';

    protected $fillable = [
        'user_id',
        'plan_type',
        'stripe_product_id',
        'stripe_price_id',
        'stripe_subscription_id',
        'status',
        'unlocked_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'unlocked_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Unlock a plan. Stripe's webhook is the source of truth; the checkout
     * return path calls the same method so a missing webhook does not leave a
     * paid customer locked out.
     */
    public static function grant(
        int $userId,
        string $planType,
        ?string $productId = null,
        ?string $priceId = null,
        ?string $subscriptionId = null
    ): self {
        $access = self::firstOrCreate(
            ['user_id' => $userId, 'plan_type' => $planType],
            ['status' => 'active', 'unlocked_at' => now()]
        );

        $access->update([
            'status' => 'active',
            'stripe_product_id' => $productId ?? $access->stripe_product_id,
            'stripe_price_id' => $priceId ?? $access->stripe_price_id,
            'stripe_subscription_id' => $subscriptionId ?? $access->stripe_subscription_id,
            'unlocked_at' => now(),
            'expires_at' => null,
        ]);

        return $access;
    }

    /**
     * A failed payment does not cut access off immediately: monthly features
     * stay visible for PLAN_GRACE_DAYS before locking. A one-time full plan is
     * never affected.
     */
    public static function markPastDue(int $userId, ?int $graceDays = null): void
    {
        $graceDays = $graceDays ?? (int) env('PLAN_GRACE_DAYS', 7);

        self::where('user_id', $userId)
            ->where('plan_type', 'monthly')
            ->update(['status' => 'past_due', 'expires_at' => now()->addDays($graceDays)]);
    }

    public static function markCanceled(int $userId, ?string $endsAt = null): void
    {
        self::where('user_id', $userId)
            ->where('plan_type', 'monthly')
            ->update(['status' => 'canceled', 'expires_at' => $endsAt ? now()->parse($endsAt) : now()]);
    }

    /**
     * A refund takes the plan away, whichever plan it belonged to.
     */
    public static function markInactive(int $userId, string $planType): void
    {
        self::where('user_id', $userId)
            ->where('plan_type', $planType)
            ->update(['status' => 'inactive', 'expires_at' => now()]);
    }

    public static function forUser(int $userId): array
    {
        return self::where('user_id', $userId)->get()->all();
    }

    public static function hasFullPlan(int $userId): bool
    {
        return self::where('user_id', $userId)
            ->where('plan_type', 'full_plan')
            ->where('status', 'active')
            ->exists();
    }

    public static function hasMonthly(int $userId): bool
    {
        $access = self::where('user_id', $userId)
            ->where('plan_type', 'monthly')
            ->where('status', 'past_due')
            ->first();

        if ($access && $access->expires_at && $access->expires_at->isFuture()) {
            return true; // inside the grace period
        }

        return self::where('user_id', $userId)
            ->where('plan_type', 'monthly')
            ->where('status', 'active')
            ->exists();
    }

    public static function isPaid(int $userId): bool
    {
        return self::hasFullPlan($userId) || self::hasMonthly($userId);
    }
}
