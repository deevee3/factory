<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Billable, HasFactory, Notifiable;

    /**
     * This app's identity table is namespaced tpf_ inside the shared database.
     */
    protected $table = 'tpf_users';

    /**
     * Sign-in goes through the shared Albert Pass WorkOS application only, so
     * `password` stays nullable and is never set by the app.
     */
    protected $fillable = [
        'workos_user_id',
        'email',
        'display_name',
        'role',
        'neighborhood',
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

    public function isVenueHost(): bool
    {
        return $this->role === 'venue_host';
    }

    /**
     * Venues whose host email matches this user's WorkOS email (PRD: venue
     * dashboard access rule).
     */
    public function venues(): Builder
    {
        return Venue::where('email', $this->email);
    }

    public function rsvps(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Rsvp::class, 'user_id');
    }
}
