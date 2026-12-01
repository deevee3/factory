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
     * SignalTeardown's own table in the shared database.
     */
    protected $table = 'app32_users';

    /**
     * Sign-in is WorkOS AuthKit (the shared Albert Pass application) only.
     * There is no local password login, so `password` stays nullable.
     */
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

    public function planState(): HasOne
    {
        return $this->hasOne(PlanState::class, 'user_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(Target::class, 'user_id');
    }

    /**
     * The plan the app gates on: Pilot is active only while the Stripe
     * subscription reports an active status in app32_plan_states. The
     * defaults are passed explicitly so the freshly created row is readable
     * in the same request that creates it (firstOrCreate does not reload the
     * column defaults from the database).
     */
    public function plan(): PlanState
    {
        return PlanState::firstOrCreate(
            ['user_id' => $this->id],
            ['plan' => 'Free', 'status' => 'free'],
        );
    }

    public function isPaid(): bool
    {
        return $this->plan()->status === 'active';
    }
}
