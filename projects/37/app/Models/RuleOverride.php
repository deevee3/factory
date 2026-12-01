<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuleOverride extends Model
{
    protected $table = 'undo_ledger_rule_overrides';

    protected $fillable = [
        'team_id',
        'action_type',
        'reversible',
        'undo_behavior',
        'created_by',
    ];

    protected $casts = [
        'reversible' => 'boolean',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team_id');
    }
}
