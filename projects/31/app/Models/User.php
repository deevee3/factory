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
     * AdLoop's identity/billing table (PRD: app_31_users), also namespaced
     * inside this app's own Postgres schema when the shared DB is enabled.
     */
    protected $table = 'app_31_users';

    protected $fillable = [
        'name',
        'email',
        'workos_id',
        'plan',
        'pilot_status',
        'weekly_target',
        'export_format',
        'timezone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Every AdLoop account starts on the free proof-only pilot with a 5-brief
     * weekly pack, so a newly created user has the same defaults as the
     * database columns (and can be read before a refresh).
     */
    protected $attributes = [
        'plan' => 'free',
        'weekly_target' => 5,
        'export_format' => 'csv',
        'timezone' => 'UTC',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'trial_ends_at' => 'datetime',
            'weekly_target' => 'integer',
        ];
    }

    /**
     * Entitlements for this user's plan. Falls back to the free pilot limits
     * when the plan row is missing.
     */
    public function limits(): PlanLimit
    {
        return PlanLimit::forPlan($this->plan ?? 'free');
    }

    /**
     * A live Stripe subscription upgrades the plan; a cancelled one drops
     * limits back to free while leaving saved packs viewable (PRD Billing).
     */
    public function isPaid(): bool
    {
        $subscription = $this->subscription('default');

        return $subscription !== null && ! $subscription->canceled();
    }

    public function packs()
    {
        return $this->hasMany(BriefPack::class, 'user_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'user_id');
    }

    public function adAccounts()
    {
        return $this->hasMany(AdAccount::class, 'user_id');
    }
}
