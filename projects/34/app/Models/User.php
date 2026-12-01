<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Billable, HasFactory, Notifiable;

    /**
     * Clear Plate's identity table, namespaced inside the shared database.
     */
    protected $table = 'ft_users';

    /**
     * Sign-in is WorkOS AuthKit only (shared Albert Pass application), so
     * `password` is never set by the app. `plan_status` is 'free' or 'paid'.
     */
    protected $fillable = [
        'workos_user_id',
        'email',
        'display_name',
        'plan_status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'trial_ends_at' => 'datetime',
        ];
    }

    /**
     * Free-plan limits from the PRD: 5 saved items, 1 swap plan, 3 feeling
     * logs. Paying users are unlimited.
     */
    public const FREE_ITEM_LIMIT = 5;
    public const FREE_PLAN_LIMIT = 1;
    public const FREE_LOG_LIMIT = 3;

    public function canSaveMoreItems(): bool
    {
        return $this->isPaid() || $this->savedItems()->count() < self::FREE_ITEM_LIMIT;
    }

    public function canCreatePlan(): bool
    {
        return $this->isPaid() || $this->plans()->count() < self::FREE_PLAN_LIMIT;
    }

    public function canLogFeelings(): bool
    {
        return $this->isPaid() || $this->feelingLogs()->count() < self::FREE_LOG_LIMIT;
    }

    /**
     * A user is paying when the profile says so or an app-side Stripe
     * subscription is active. Feature gating reads this.
     */
    public function isPaid(): bool
    {
        if ($this->plan_status === 'paid') {
            return true;
        }

        return $this->appSubscriptions()->where('status', 'active')->exists();
    }

    public function savedItems()
    {
        return $this->hasMany(UserItem::class);
    }

    public function swaps()
    {
        return $this->hasMany(Swap::class);
    }

    public function plans()
    {
        return $this->hasMany(Plan::class);
    }

    public function feelingLogs()
    {
        return $this->hasMany(FeelingLog::class);
    }

    public function appSubscriptions()
    {
        return $this->hasMany(AppSubscription::class);
    }
}
