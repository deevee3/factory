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
     * Handmark's own namespace inside the shared iMac Postgres (PRD data
     * model: human_artifacts_users).
     */
    protected $table = 'human_artifacts_users';

    /**
     * The attributes that are mass assignable.
     *
     * Sign-in goes through the shared Albert Pass WorkOS application only,
     * so `password` stays nullable and is never set by the app. `role` is
     * 'creator' once the account has submitted an artifact, 'collector'
     * otherwise.
     */
    protected $fillable = [
        'name',
        'email',
        'workos_user_id',
        'role',
        // Cashier writes the Stripe customer id when a customer is created.
        'stripe_id',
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

    /**
     * The creator profiles this account has submitted artifacts under.
     */
    public function creators(): HasMany
    {
        return $this->hasMany(Creator::class, 'user_id');
    }

    /**
     * Artifacts this account submitted (through its creator profiles).
     */
    public function artifacts(): \Illuminate\Database\Eloquent\Builder
    {
        return Artifact::whereIn('creator_id', $this->creators()->pluck('id'));
    }

    /**
     * Purchases this account made through Stripe.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    /**
     * The app's plan record (free / Pro Collector), mirrored from Stripe.
     */
    public function membership(): HasMany
    {
        return $this->hasMany(Membership::class, 'user_id');
    }

    /**
     * True when Stripe has confirmed an active Pro Collector membership.
     */
    public function isProCollector(): bool
    {
        return Membership::where('user_id', $this->id)
            ->where('plan', Membership::PLAN_PRO)
            ->where('status', Membership::STATUS_ACTIVE)
            ->exists();
    }
}
