<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Action extends Model
{
    protected $table = 'undo_ledger_actions';

    protected $fillable = [
        'team_id',
        'action_type',
        'intent',
        'target',
        'expected_effect',
        'status',
        'reversible',
        'undo_reason',
        'created_by',
        'executed_at',
        'undone_at',
    ];

    protected $casts = [
        'reversible' => 'boolean',
        'executed_at' => 'datetime',
        'undone_at' => 'datetime',
    ];

    public function effects(): HasMany
    {
        return $this->hasMany(ActionEffect::class, 'action_id');
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(AuditEvent::class, 'action_id')->orderBy('id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team_id');
    }
}
