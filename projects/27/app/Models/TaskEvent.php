<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * hold_agent_events — the audit trail: status changes, uploads, approvals,
 * refunds, assignments, and Stripe webhook outcomes.
 */
class TaskEvent extends Model
{
    public $timestamps = false;

    protected $table = 'hold_agent_events';

    protected $fillable = [
        'task_id',
        'actor_id',
        'event_type',
        'message',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(?Task $task, User|null $actor, string $type, string $message): TaskEvent
    {
        return TaskEvent::create([
            'task_id' => $task?->id,
            'actor_id' => $actor?->id,
            'event_type' => $type,
            'message' => $message,
            'created_at' => now(),
        ]);
    }
}
