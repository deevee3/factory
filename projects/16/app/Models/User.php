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
     * Dock Decision's identity table, namespaced inside the shared database.
     * Sign-in is WorkOS AuthKit only, so `password` is never set by the app.
     */
    protected $table = 'lobster_users';

    protected $fillable = [
        'workos_id',
        'email',
        'display_name',
        'role',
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
     * The app profile for this fisherman (co-op, season dates, plan status).
     */
    public function profile()
    {
        return $this->hasOne(Profile::class, 'user_id');
    }

    public function trips()
    {
        return $this->hasMany(Trip::class, 'user_id')->orderBy('trip_date', 'desc');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'user_id');
    }

    public function billingEvents()
    {
        return $this->hasMany(BillingEvent::class, 'user_id');
    }

    /**
     * Is this fisherman able to use paid features right now?
     *
     * plan_status is the source of truth the app reads (PRD: "the app reads
     * plan_status to show paid or free features"). 'grace' covers a cancelled
     * or failed payment: paid features stay on until the current billing
     * period ends, or for the 7-day grace period after a failed charge.
     */
    public function isPaid(): bool
    {
        return $this->profile ?->isPaid() ?? false;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
