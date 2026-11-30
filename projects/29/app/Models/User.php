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
     * OnlyHere Cincinnati's identity table, namespaced so it never collides
     * with another app in the shared iMac database.
     */
    protected $table = 'local_only_users';

    protected $fillable = [
        'name',
        'email',
        'workos_id',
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
     * Items this user has saved.
     */
    public function saves()
    {
        return $this->hasMany(Save::class);
    }

    /**
     * Business records this user manages (created on listing submission or
     * when claiming a featured listing).
     */
    public function businesses()
    {
        return $this->hasMany(Business::class);
    }

    /**
     * Featured listings claimed through this user's business records.
     */
    public function featuredListings()
    {
        return $this->hasManyThrough(FeaturedListing::class, Business::class);
    }
}
