<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
     * Sign-in goes through WorkOS AuthKit (the shared Albert Pass application)
     * only, so there is no local password. `role` and `plan` gate the app's
     * pages; `subscription_status` mirrors the Stripe subscription state.
     */
    protected $fillable = [
        'name',
        'email',
        'workos_id',
        'role',
        'plan',
        'subscription_status',
        'subscription_expires_at',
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
            'subscription_expires_at' => 'datetime',
        ];
    }

    /**
     * This user's couple profile.
     */
    public function couple(): HasOne
    {
        return $this->hasOne(Couple::class, 'user_id');
    }

    /**
     * Staff (Den reviewers) may open the admin review page.
     */
    public function isStaff(): bool
    {
        if ($this->role === 'staff') {
            return true;
        }

        // Den reviewers are recognised by their email allowlist too, so a
        // staff account signed in for the first time is not locked out.
        $allowList = array_map(
            fn (string $email) => strtolower(trim($email)),
            array_filter(explode(',', (string) config('factory.staff_emails')))
        );

        return in_array(strtolower((string) $this->email), $allowList, true);
    }

    /**
     * Pilot plan unlocks the monthly summary, admin review and export.
     */
    public function isPilot(): bool
    {
        return $this->plan === 'pilot';
    }
}
