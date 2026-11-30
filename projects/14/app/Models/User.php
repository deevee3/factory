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
     * This app's identity table, namespaced for the shared iMac database.
     */
    protected $table = 'recommender_users';

    /**
     * Sign-in is WorkOS AuthKit only, so `password` is never set.
     */
    protected $fillable = [
        'name',
        'email',
        'workos_user_id',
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

    public function profile(): Profile
    {
        return Profile::firstOrCreate(
            ['user_id' => $this->id],
            ['taste_tags' => '', 'dietary_need' => 'None', 'budget_preference' => '$25–50', 'city' => 'Cincinnati'],
        );
    }

    public function curator(): ?Curator
    {
        return Curator::where('user_id', $this->id)->where('role', 'curator')->first();
    }

    public function isCurator(): bool
    {
        return $this->curator() !== null;
    }

    /**
     * An active subscription unlocks unlimited asks; a paid grant unlocks one
     * ask (single) or unlimited asks until it expires.
     */
    public function hasActiveSubscription(): bool
    {
        return PlanSubscription::where('user_id', $this->id)
            ->where('status', 'active')
            ->exists();
    }

    public function accessGrants()
    {
        return $this->hasMany(AccessGrant::class, 'user_id');
    }

    public function activeGrants()
    {
        return AccessGrant::where('user_id', $this->id)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderBy('created_at');
    }

    public function canAsk(): bool
    {
        return $this->hasActiveSubscription() || $this->activeGrants()->exists();
    }

    /**
     * Consume one single-pick credit when an ask is submitted. Unlimited
     * grants are never spent.
     */
    public function consumeAskCredit(): void
    {
        if ($this->hasActiveSubscription()) {
            return;
        }

        $grant = $this->activeGrants()->where('grant_type', 'single')->first();

        if ($grant) {
            $grant->update(['status' => 'spent']);
        }
    }

    public function asks()
    {
        return $this->hasMany(AskRequest::class, 'user_id')->orderBy('created_at', 'desc');
    }
}
