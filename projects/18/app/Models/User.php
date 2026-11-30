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
     * Quiet Den's identity table, namespaced inside the shared database.
     *
     * Sign-in is WorkOS AuthKit (the shared Albert Pass application) only, so
     * `password` is never set by the app.
     */
    protected $table = 'den_rooms_users';

    protected $fillable = [
        'workos_user_id',
        'email',
        'name',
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
     * Membership rows for this user.
     */
    public function memberships()
    {
        return $this->hasMany(Member::class, 'user_id');
    }

    /**
     * The rooms this user can read: every room they are a member of.
     */
    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'den_rooms_members', 'user_id', 'room_id');
    }

    /**
     * Rooms this user hosts.
     */
    public function hostedRooms()
    {
        return $this->hasMany(Room::class, 'host_user_id');
    }

    /**
     * Does this user have a room they host with an active subscription?
     */
    public function isHost(): bool
    {
        return $this->hostedRooms()->count() > 0;
    }
}
