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

    public function licenses()
    {
        return $this->hasMany(License::class, 'user_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id')->latest();
    }

    public function pilotSignups()
    {
        return $this->hasMany(PilotSignup::class, 'user_id')->latest();
    }

    /**
     * Admin check for the admin-only routes: an ownpack_user_roles row with
     * role=admin, or the email configured as this app's admin (env default,
     * overridable on the admin settings page).
     */
    public function isAdmin(): bool
    {
        if (UserRole::hasRole($this, 'admin')) {
            return true;
        }

        $configured = Setting::value('admin_email', (string) config('ownpack.admin_email'));

        return $configured !== '' && strtolower($this->email) === strtolower($configured);
    }
}
