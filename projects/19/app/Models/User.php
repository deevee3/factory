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
     * Hookline Review's identity table, namespaced inside the shared database.
     */
    protected $table = 'hookline_users';

    /**
     * Sign-in goes through the shared Albert Pass WorkOS application only, so
     * `password` is never set by the app.
     */
    protected $fillable = [
        'name',
        'email',
        'workos_id',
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
     * The app-specific profile row (display name, company, role).
     */
    public function profile()
    {
        return $this->hasOne(UserProfile::class, 'user_id');
    }

    /**
     * The reviewer row, if this user is a named human reviewer.
     */
    public function reviewer()
    {
        return $this->hasOne(Reviewer::class, 'user_id');
    }

    public function deliverables()
    {
        return $this->hasMany(Deliverable::class, 'user_id');
    }

    public function role(): string
    {
        return $this->profile?->role ?? 'free';
    }

    /**
     * A reviewer is a user with an ACTIVE hookline_reviewers row. Deactivating
     * a reviewer in onboarding takes them out of the queue.
     */
    public function isReviewer(): bool
    {
        return (bool) $this->reviewer?->active;
    }

    public function isAdmin(): bool
    {
        return $this->role() === 'admin';
    }

    /**
     * Create the profile row on first sign-in if it does not exist yet.
     */
    public function ensureProfile(): UserProfile
    {
        $profile = $this->profile;

        if (! $profile) {
            $profile = UserProfile::create([
                'user_id' => $this->id,
                'display_name' => $this->name,
                'contact_email' => $this->email,
                'role' => 'free',
            ]);

            // Eloquent caches the empty relation from the lookup above; without
            // this the caller would keep reading a null profile.
            $this->setRelation('profile', $profile);
        }

        return $profile;
    }
}
