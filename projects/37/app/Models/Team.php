<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    protected $table = 'undo_ledger_teams';

    protected $fillable = [
        'name',
        'stripe_customer_id',
        'plan',
        'webhook_token',
    ];

    protected $casts = [
        'plan' => 'string',
    ];

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'team_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(Action::class, 'team_id');
    }

    public function webhookTokens(): HasMany
    {
        return $this->hasMany(WebhookToken::class, 'team_id');
    }

    public function billingPlans(): HasMany
    {
        return $this->hasMany(BillingPlan::class, 'team_id');
    }

    public function ruleOverrides(): HasMany
    {
        return $this->hasMany(RuleOverride::class, 'team_id');
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(AuditEvent::class, 'team_id');
    }

    /*
     * Paid features (webhook intake, CSV export, rule overrides, billing
     * history) are gated on the plan the Stripe webhook writes.
     */
    public function isPaid(): bool
    {
        return $this->plan === 'paid_pilot';
    }

    public function activeWebhookToken(): ?WebhookToken
    {
        return $this->webhookTokens()
            ->where('status', 'active')
            ->orderBy('id')
            ->first();
    }

    /**
     * The first team this user belongs to — every signed-in user has one.
     */
    public static function firstForUser(User $user): ?Team
    {
        return Team::query()
            ->whereExists(function ($query) use ($user) {
                $query->select(1)
                    ->from('undo_ledger_members')
                    ->whereColumn('undo_ledger_members.team_id', 'undo_ledger_teams.id')
                    ->where('undo_ledger_members.workos_user_id', $user->id);
            })
            ->orderBy('id')
            ->first();
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->where('workos_user_id', $user->id)->exists();
    }

    public function isOwner(User $user): bool
    {
        return $this->members()
            ->where('workos_user_id', $user->id)
            ->where('role', 'owner')
            ->exists();
    }
}
