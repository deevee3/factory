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
     * SpendGate's identity table, namespaced inside the shared database.
     */
    protected $table = 'spendgate_users';

    /**
     * Sign-in goes through WorkOS AuthKit only, so `password` is never set
     * by the app. `role` follows the team plan: 'free' until a Stripe
     * subscription is active, then 'paid'.
     */
    protected $fillable = [
        'workos_id',
        'email',
        'display_name',
        'role',
        'stripe_id',
        'trial_ends_at',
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
     * The team this user runs. Signing in creates it if it does not exist.
     */
    public function team()
    {
        return $this->hasOne(Team::class, 'user_id');
    }
}
