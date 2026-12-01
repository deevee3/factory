<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $table = 'ownpath_plans';

    protected $fillable = [
        'user_id',
        'expense_id',
        'estimated_equity',
        'ownership_score',
        'next_action',
        'status',
    ];

    protected $casts = [
        'estimated_equity' => 'float',
        'ownership_score' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class, 'expense_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(PlanAction::class, 'plan_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProgressReview::class, 'plan_id');
    }

    /**
     * Ownership score as the plan actually moves. Same PRD formula, but
     * months_of_ownership is the number of completed checklist steps and
     * converted_equity_share is the share those steps have converted.
     * Fully completed, this equals the 12-month estimate.
     */
    public function progressScore(): int
    {
        // Query the actions fresh: a plan's checklist changes while the user
        // works through it, and a cached relation would report an old score.
        $actions = $this->actions()->get();
        $total = $actions->count();

        if ($total === 0) {
            return 0;
        }

        $done = $actions->where('done', true)->count();
        $monthsOfOwnership = min(12, $done);
        $convertedEquityShare = ($this->expense->equity_share / 100) * ($done / $total);

        return (int) min(100, round($monthsOfOwnership * 5 + $convertedEquityShare * 100));
    }
}
