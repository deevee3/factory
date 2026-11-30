<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Billable, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * Sign-in goes through WorkOS AuthKit only. There is no local password
     * login, so `password` stays nullable and is never set by the kit.
     */
    protected $fillable = [
        'name',
        'email',
        'workos_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function audits(): HasMany
    {
        return $this->hasMany(Audit::class, 'user_id');
    }

    public function planGrants(): HasMany
    {
        return $this->hasMany(PlanGrant::class, 'user_id');
    }

    /**
     * Which plan this user can use right now: free, pilot, or team.
     * Plan grants (Stripe webhook or a recorded pilot payment) are the source
     * of truth; an active Cashier subscription counts too, so a Team Audit
     * checkout works even before the webhook lands.
     */
    public function plan(): string
    {
        $plan = PlanGrant::activePlanFor($this->id);

        if ($plan !== 'free') {
            return $plan;
        }

        $subscription = $this->subscription('default');

        return $subscription && $subscription->active() ? 'team' : 'free';
    }

    public function isPaid(): bool
    {
        return $this->plan() !== 'free';
    }

    /**
     * The plan name shown on badges and the billing page: Free, Audit Pilot,
     * or Team Audit.
     */
    public function planLabel(): string
    {
        return config('factory.plans')[$this->plan()]['name'] ?? 'Free';
    }

    /**
     * Free plan: one audit. Paid plans: as many as the team needs.
     */
    public function canCreateAudit(): bool
    {
        return $this->isPaid() || $this->audits()->count() < 1;
    }
}
