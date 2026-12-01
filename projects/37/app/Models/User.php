<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /**
     * The team memberships this user has. workos_user_id is the local user row
     * created from the WorkOS identity.
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Member::class, 'workos_user_id');
    }

    public function teams(): array
    {
        return $this->memberships()->get()->map(fn (Member $member) => $member->team)->filter()->all();
    }

    public function team(): ?Team
    {
        return Team::firstForUser($this);
    }

    /*
     * Paid access in UndoLedger is per team: the team's plan is set by the
     * Stripe subscription webhook, and the paid features (webhook intake,
     * audit export, rule overrides, billing history) check it.
     */
    public function hasPaidAccess(): bool
    {
        foreach ($this->teams() as $team) {
            if ($team->isPaid()) {
                return true;
            }
        }

        return false;
    }
}
