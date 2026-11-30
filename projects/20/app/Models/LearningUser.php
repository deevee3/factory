<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

class LearningUser extends Authenticatable
{
    use Billable, Notifiable;

    /**
     * SprintLoop's identity table (PRD data model). Sign-in is WorkOS
     * AuthKit only — there is no local password login.
     */
    protected $table = 'learning_users';

    protected $fillable = [
        'name',
        'email',
        'workos_user_id',
        'role',
        'plan',
        'subscription_status',
        'goal',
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
     * Every sprint this learner has started, newest first.
     */
    public function sprints(): HasMany
    {
        return $this->hasMany(LearningUserSprint::class, 'user_id');
    }

    /**
     * The sprint currently being worked on, if any.
     */
    public function activeSprint(): ?LearningUserSprint
    {
        return $this->sprints()
            ->where('status', '!=', 'completed')
            ->latest('created_at')
            ->first();
    }

    /**
     * The app's billing records (one per plan purchased).
     */
    public function billingRecords(): HasMany
    {
        return $this->hasMany(LearningSubscription::class, 'user_id');
    }

    /**
     * Is there a paid, active plan? Review access depends on this.
     */
    public function paidAccess(): bool
    {
        return $this->billingRecords()->where('status', 'active')->exists();
    }

    public function isReviewer(): bool
    {
        return $this->role === 'reviewer';
    }

    /**
     * Cashier builds the subscription foreign key from the model name
     * (learning_user_id). The subscriptions table shipped with the kit
     * keeps the column named user_id, so pin it here.
     */
    public function getForeignKey(): string
    {
        return 'user_id';
    }
}
