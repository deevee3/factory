<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\FraudFlag;
use App\Services\RuleEngine;

class Team extends Model
{
    protected $table = 'spendgate_teams';

    protected $fillable = [
        'user_id',
        'name',
        'plan',
        'billing_status',
        'stripe_subscription_id',
    ];

    /**
     * The team a signed-in user runs. A team is created, with its default card
     * and rules, the first time a user signs in.
     */
    public static function forUser(User $user): Team
    {
        // Queried by user_id rather than through the relation, so a user model
        // instance whose `team` relation was resolved before the team existed
        // never creates a second team.
        $team = Team::where('user_id', $user->id)->first();

        if (! $team) {
            $team = Team::create([
                'user_id' => $user->id,
                'name' => $user->display_name.' team',
                'plan' => 'free',
                'billing_status' => 'none',
            ]);

            $team->seedDefaults();
        }

        $user->setRelation('team', $team);

        return $team;
    }

    /**
     * The seeded sample team that ships with the app (no WorkOS owner yet).
     * Its requests are the PRD's three sample decisions shown on the landing
     * page.
     */
    public static function sampleTeam(): ?Team
    {
        return Team::whereNull('user_id')->first();
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function cards()
    {
        return $this->hasMany(Card::class, 'team_id');
    }

    public function requests()
    {
        return $this->hasMany(SpendRequest::class, 'team_id');
    }

    public function rules()
    {
        return $this->hasMany(Rule::class, 'team_id');
    }

    public function keywords()
    {
        return $this->hasMany(Keyword::class, 'team_id');
    }

    public function merchantCategories()
    {
        return $this->hasMany(MerchantCategory::class, 'team_id');
    }

    public function apiKeys()
    {
        return $this->hasMany(ApiKey::class, 'team_id');
    }

    public function auditEvents()
    {
        return $this->hasMany(AuditEvent::class, 'team_id');
    }

    /**
     * Fraud flags hang off requests, so a team's flags are the flags on its
     * own requests.
     */
    public function flags()
    {
        return FraudFlag::whereIn('request_id', $this->requests()->pluck('id')->all());
    }

    /**
     * Paid means a plan other than Free with a live Stripe subscription. Rule
     * editing and audit export are paid features per the PRD.
     */
    public function isPaid(): bool
    {
        return $this->plan !== 'free' && $this->billing_status === 'active';
    }

    /**
     * The plan spend limit in dollars per month, from spendgate_plan_limits.
     */
    public function monthlyLimit(): float
    {
        return (float) PlanLimit::monthlyLimitFor($this->plan);
    }

    /**
     * The team's rule engine, scoped to this team's stored rules.
     */
    public function engine(): RuleEngine
    {
        return new RuleEngine($this);
    }

    /**
     * A new team starts with the public default rules, keyword map, category
     * lists, and one card (AGENT-001, $500 budget, $200 daily limit, $100 max
     * amount) — the PRD's day-one seed for every team.
     */
    public function seedDefaults(): Card
    {
        foreach (Rule::whereNull('team_id')->get() as $rule) {
            Rule::create([
                'team_id' => $this->id,
                'condition_type' => $rule->condition_type,
                'condition_value' => $rule->condition_value,
                'score' => $rule->score,
                'action' => $rule->action,
                'enabled' => $rule->enabled,
            ]);
        }

        foreach (Keyword::whereNull('team_id')->get() as $keyword) {
            Keyword::create([
                'team_id' => $this->id,
                'keyword' => $keyword->keyword,
                'type' => $keyword->type,
                'enabled' => $keyword->enabled,
            ]);
        }

        foreach (MerchantCategory::whereNull('team_id')->get() as $category) {
            MerchantCategory::create([
                'team_id' => $this->id,
                'name' => $category->name,
                'status' => $category->status,
                'enabled' => $category->enabled,
            ]);
        }

        $card = Card::create([
            'team_id' => $this->id,
            'card_id' => 'AGENT-001',
            'name' => 'Default agent card',
            'monthly_budget' => 500,
            'remaining_budget' => 500,
            'daily_limit' => 200,
            'max_amount' => 100,
            'status' => 'active',
        ]);

        AuditEvent::create([
            'team_id' => $this->id,
            'actor' => 'spendgate',
            'action' => 'team_created_with_default_rules_and_card '.$this->name,
        ]);

        return $card;
    }
}
