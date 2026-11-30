<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

/**
 * A WorkOS-authenticated person in one org (PRD: home_anchor_users).
 *
 * Sign-in is WorkOS AuthKit only, through the shared Albert Pass application,
 * so `password` is never set. `role` decides what the person can open:
 * admin (org settings and billing), staff (clients, resources, reports),
 * client (their own anchor).
 */
class User extends Authenticatable
{
    use Billable, HasFactory, Notifiable;

    protected $table = 'home_anchor_users';

    protected $fillable = [
        'workos_user_id',
        'org_id',
        'role',
        'name',
        'email',
        'notification_preferences',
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
            'notification_preferences' => 'boolean',
        ];
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'staff'], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    public function org()
    {
        return $this->belongsTo(Org::class, 'org_id');
    }

    /**
     * The client record a signed-in client is attached to.
     */
    public function client()
    {
        return $this->hasOne(Client::class, 'user_id');
    }
}
