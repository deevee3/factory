<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

/**
 * HoldKeeper identity, stored in hold_agent_users. Sign-in is WorkOS AuthKit
 * through the shared Albert Pass application (no local password).
 *
 * role: `user`, `agent`, `admin` — the PRD's access levels.
 * credits: completed calls the user can still book.
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Billable, HasFactory, Notifiable;

    public const ROLES = ['user', 'agent', 'admin'];

    protected $table = 'hold_agent_users';

    protected $fillable = [
        'workos_id',
        'email',
        'name',
        'role',
        'plan_status',
        'credits',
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
            'notification_preferences' => 'array',
            'credits' => 'integer',
        ];
    }

    /**
     * Notification preferences the settings page stores: which of the three
     * real moments the user wants told about. Missing keys default to on.
     */
    public function wantsNotification(string $key): bool
    {
        $preferences = $this->notification_preferences ?? [];

        return array_key_exists($key, $preferences) ? (bool) $preferences[$key] : true;
    }

    public function isAgent(): bool
    {
        return in_array($this->role, ['agent', 'admin'], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasCredits(): bool
    {
        return $this->credits > 0;
    }

    /**
     * True when the user has paid in some way: an active or cancelled Stripe
     * subscription, or at least one completed Stripe payment on file.
     */
    public function hasPlan(): bool
    {
        return $this->plan_status !== 'none'
            || $this->payments()->where('status', 'completed')->exists();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'user_id');
    }
}
