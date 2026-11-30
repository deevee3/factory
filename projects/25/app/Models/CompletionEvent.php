<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A completion of an anchor (PRD: home_anchor_completion_events). Completion
 * is an event, never a boolean on the anchor, so a client can complete an
 * anchor more than once and the history stays intact.
 */
class CompletionEvent extends Model
{
    protected $table = 'home_anchor_completion_events';

    protected $fillable = [
        'anchor_id',
        'completed_at',
        'completed_by_user_id',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }
}
