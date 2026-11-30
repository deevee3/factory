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
     * PlainPage plan state (PRD roles: visitor, signed-in free user,
     * paying user). This is the app's own billing state, stored in
     * am_subscriptions and written by the Stripe webhook.
     */
    public function plan(): ?AppSubscription
    {
        return AppSubscription::where('user_id', $this->id)
            ->where('status', 'active')
            ->latest('id')
            ->first();
    }

    /**
     * A paid plan (Template or Build) unlocks copy review, the build brief,
     * HTML export, and more than one page.
     */
    public function isPaid(): bool
    {
        return $this->plan() !== null;
    }

    /**
     * Plan name shown on the dashboard, editor, and billing page.
     */
    public function planName(): string
    {
        $plan = $this->plan();

        if (! $plan) {
            return 'Free';
        }

        return BillingPlan::find($plan->plan_id)?->name ?? 'Free';
    }

    /**
     * Free plan: one page total (one draft, published as that same page).
     * Paid plans (Template, Build): unlimited pages.
     */
    public function canCreatePage(): bool
    {
        return $this->isPaid() || Page::where('user_id', $this->id)->count() < 1;
    }

    public function settings(): UserSetting
    {
        return UserSetting::firstOrCreate(['user_id' => $this->id]);
    }
}
