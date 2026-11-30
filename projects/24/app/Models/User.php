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
     * Stumble Deck's identity table, namespaced inside the shared database.
     */
    protected $table = 'serendipity_users';

    /**
     * The attributes that are mass assignable.
     *
     * Sign-in goes through WorkOS AuthKit only, so `password` stays
     * nullable and is never set by the app.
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
     * This user's app-level plan state (created on first use).
     */
    public function settings(): UserSettings
    {
        return UserSettings::firstOrCreate(
            ['user_id' => $this->id],
            ['plan' => 'free', 'subscription_status' => 'none'],
        );
    }

    /**
     * Mirror the actual Stripe subscription into serendipity_user_settings,
     * so plan gating reads the stored plan rather than guessing.
     */
    public function syncPlan(): UserSettings
    {
        $subscription = $this->subscription('default');

        if (! $subscription) {
            $status = 'none';
        } elseif ($subscription->canceled()) {
            $status = 'canceled';
        } elseif ($subscription->pastDue()) {
            $status = 'failed';
        } elseif ($subscription->active()) {
            $status = 'active';
        } else {
            $status = 'canceled';
        }

        $settings = $this->settings();

        $settings->update([
            'plan' => $status === 'active' ? 'pilot' : 'free',
            'subscription_status' => $status,
        ]);

        return $settings;
    }

    /**
     * Pilot features (weekly card sets, exports) are available only while
     * the stored plan is pilot and the subscription is active.
     */
    public function isPilot(): bool
    {
        $settings = $this->settings();

        return $settings->plan === 'pilot' && $settings->subscription_status === 'active';
    }
}
