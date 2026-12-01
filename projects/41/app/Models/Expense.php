<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    protected $table = 'ownpath_expenses';

    protected $fillable = [
        'user_id',
        'expense_name',
        'monthly_cost',
        'keyword',
        'equity_share',
        'next_action',
        'active',
    ];

    protected $casts = [
        'monthly_cost' => 'float',
        'equity_share' => 'integer',
        'active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class, 'expense_id');
    }

    /**
     * Apply the PRD's keyword rule: equity share, next action, checklist steps.
     */
    public function applyKeywordRule(): void
    {
        $rule = KeywordRule::for($this->keyword ?: $this->expense_name);

        $this->equity_share = $rule->equity_share;
        $this->next_action = $rule->next_action;
    }

    /**
     * PRD: estimated_equity_after_12_months = monthly_cost × 12 × equity_share.
     * An estimate, not a guarantee.
     */
    public function estimated_equity(): float
    {
        return round($this->monthly_cost * 12 * ($this->equity_share / 100), 2);
    }

    /**
     * PRD ownership-score rule for the initial 12-month estimate:
     * min(100, 12 × 5 + equity_share × 100) — with equity_share in percent.
     */
    public function estimated_score(): int
    {
        return (int) min(100, 12 * 5 + $this->equity_share);
    }
}
