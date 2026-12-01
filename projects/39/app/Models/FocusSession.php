<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class FocusSession extends Model
{
    protected $table = 'attention_repair_sessions';

    protected $fillable = [
        'user_id',
        'content_type_id',
        'duration_seconds',
        'started_at',
        'ended_at',
        'elapsed_seconds',
        'distraction_count',
        'completed',
        'reflection',
        'pack_item_id',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'completed' => 'boolean',
        ];
    }

    public function isOpen(): bool
    {
        return ! $this->completed;
    }

    /**
     * Elapsed time in seconds. For a completed session it is the value saved
     * when the session ended; for an open session it is the time since
     * started_at, capped at the target duration. The browser timer is only the
     * transient display of this number.
     */
    public function elapsedSeconds(): int
    {
        if ($this->completed) {
            return (int) $this->elapsed_seconds;
        }

        $elapsed = Carbon::now()->getTimestamp() - $this->started_at->getTimestamp();

        return max(0, min($elapsed, (int) $this->duration_seconds));
    }

    /**
     * Progress = elapsed_seconds / duration_seconds * 100 (PRD rule).
     */
    public function progressPercent(): int
    {
        if ($this->duration_seconds <= 0) {
            return 0;
        }

        return (int) round(($this->elapsedSeconds() / $this->duration_seconds) * 100);
    }

    public function durationMinutes(): int
    {
        return (int) round($this->duration_seconds / 60);
    }

    public function contentTypeName(): string
    {
        return $this->content_type_id
            ? (ContentType::find($this->content_type_id)?->name ?? 'Untitled')
            : 'Untitled';
    }
}
