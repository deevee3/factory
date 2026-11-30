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
     * Rampwork's identity table, namespaced inside the shared database.
     */
    protected $table = 'exit_ramp_users';

    /**
     * Sign-in goes through WorkOS AuthKit only, so `password` is never set
     * by the app.
     */
    protected $fillable = [
        'workos_id',
        'email',
        'display_name',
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

    public function profile()
    {
        return $this->hasOne(Profile::class, 'workos_user_id', 'workos_id');
    }

    public function audits()
    {
        return $this->hasMany(Audit::class)->orderBy('created_at', 'desc');
    }

    public function orders()
    {
        return $this->hasMany(Order::class)->orderBy('created_at', 'desc');
    }

    public function artifacts()
    {
        return $this->hasMany(Artifact::class)->orderBy('created_at', 'desc');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->orderBy('created_at', 'desc');
    }

    /**
     * The app role that gates the review queue: 'staff' for the reviewer,
     * 'user' for everyone else.
     */
    public function role(): string
    {
        return $this->profile?->role ?? 'user';
    }

    public function isStaff(): bool
    {
        return $this->role() === 'staff';
    }

    /**
     * Plan status shown on the dashboard, billing, and settings pages.
     */
    public function planStatus(): string
    {
        return $this->profile?->plan_status ?? 'free';
    }

    public function hasPaidPlan(string $plan): bool
    {
        return Order::paidFor($this, $plan) !== null;
    }
}
