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
     * Hangover Ledger's identity table, namespaced inside the shared
     * iMac database (schema hangover_ledger).
     */
    protected $table = 'hangover_users';

    /**
     * Sign-in is WorkOS AuthKit (shared Albert Pass application) only, so
     * `password` is never set here. `plan` is the access level Stripe drives:
     * free, recovery, or pilot. `hourly_value` is the user's own hourly value,
     * used when a log leaves it blank.
     */
    protected $fillable = [
        'workos_user_id',
        'email',
        'display_name',
        'hourly_value',
        'plan',
        'pilot_org_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'hourly_value' => 'float',
            'password' => 'hashed',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function losses()
    {
        return $this->hasMany(Loss::class, 'user_id');
    }

    public function riskFlags()
    {
        return $this->hasMany(RiskFlag::class, 'user_id');
    }

    public function cooldownActions()
    {
        return $this->hasMany(CooldownAction::class, 'user_id');
    }

    public function depositLimits()
    {
        return $this->hasMany(DepositLimit::class, 'user_id');
    }

    public function weeklyReviews()
    {
        return $this->hasMany(WeeklyReview::class, 'user_id');
    }

    public function billingEvents()
    {
        return $this->hasMany(BillingEvent::class, 'user_id');
    }

    /**
     * Paid means a Hangover Recovery subscription or a Gamblers Anonymous
     * pilot seat. Everything else (free, past_due, cancelled) is free.
     */
    public function isPaid(): bool
    {
        return in_array($this->plan, ['recovery', 'pilot'], true);
    }

    public function latestLoss(): ?Loss
    {
        return $this->losses()->orderBy('loss_time', 'desc')->first();
    }
}
