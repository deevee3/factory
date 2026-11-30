<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * hold_agent_transcripts — one line an agent recorded while on hold.
 */
class Transcript extends Model
{
    protected $table = 'hold_agent_transcripts';

    protected $fillable = [
        'task_id',
        'line',
        'timestamp',
        'agent_id',
    ];

    protected function casts(): array
    {
        return [
            'timestamp' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }
}
