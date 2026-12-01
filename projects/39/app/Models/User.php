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
     * Still Here's app identity table in the shared database (PRD data model).
     */
    protected $table = 'attention_repair_users';

    /**
     * The attributes that are mass assignable.
     *
     * Sign-in goes through the shared Albert Pass WorkOS application only, so
     * `password` stays nullable and is never set by the app. `paid_pack` is set
     * by the Stripe webhook when the pack purchase is confirmed.
     */
    protected $fillable = [
        'name',
        'email',
        'workos_user_id',
        'paid_pack',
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
            'paid_pack' => 'boolean',
        ];
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FocusSession::class, 'user_id');
    }

    public function packPurchases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PackPurchase::class, 'user_id');
    }

    /**
     * The pack is unlocked when a Stripe purchase is paid.
     */
    public function hasPack(): bool
    {
        return (bool) $this->paid_pack;
    }

    /**
     * Per-user preferences; created with the PRD defaults on first read.
     */
    public function preferences(): SessionSettings
    {
        return SessionSettings::forUser($this);
    }
}
