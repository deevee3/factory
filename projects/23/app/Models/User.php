<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Billable, HasFactory, Notifiable;

    /**
     * CareLoop's WorkOS-linked identity (PRD table careloop_users). Sign-in
     * goes through the shared Albert Pass WorkOS application only, so there
     * is no local password.
     */
    protected $table = 'careloop_users';

    protected $fillable = [
        'name',
        'email',
        'workos_user_id',
        'stripe_id', // set by Cashier when a Stripe customer is created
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

    public function workspace(): HasOne
    {
        return $this->hasOne(Workspace::class, 'user_id');
    }

    /**
     * Create the household workspace on first sign-in (PRD sign-in flow).
     * `$this->workspace` resolves the relation to a model (or null), while
     * `workspace()` returns the relation object itself.
     */
    public function ensureWorkspace(): Workspace
    {
        return $this->workspace()
            ->first()
            ?? $this->workspace()->create([
                'parent_name' => 'Mother',
                'workspace_name' => $this->name.' family',
            ]);
    }

    /**
     * Paid means an active Stripe plan: the Family Plan subscription kept by
     * Cashier, or a plan recorded in careloop_subscriptions (Setup Plan).
     */
    public function isPaid(): bool
    {
        $subscription = $this->subscription('default');

        if ($subscription && $subscription->active()) {
            return true;
        }

        $plan = CareloopSubscription::where('user_id', $this->id)->first();

        return $plan !== null && $plan->isEffective();
    }
}
