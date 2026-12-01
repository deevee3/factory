<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActionEffect extends Model
{
    protected $table = 'undo_ledger_action_effects';

    protected $fillable = [
        'action_id',
        'effect_type',
        'payload',
        'state',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function action(): BelongsTo
    {
        return $this->belongsTo(Action::class, 'action_id');
    }
}
