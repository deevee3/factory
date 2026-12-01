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
        'paid_access',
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
            'paid_access' => 'boolean',
        ];
    }

    /**
     * OwnPath: paid_access is set by the Stripe payment (the $29 Ownership
     * Plan) — either by the Checkout success redirect or by the
     * payment_intent.succeeded webhook.
     */
    public function isPaid(): bool
    {
        return (bool) $this->paid_access;
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class)->where('active', true);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }
}
