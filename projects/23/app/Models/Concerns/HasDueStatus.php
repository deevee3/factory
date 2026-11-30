<?php

namespace App\Models\Concerns;

use Carbon\Carbon;

/**
 * Shared due-status rule from the PRD:
 *   due date < today  -> Overdue
 *   due date = today  -> Due today
 *   due date > today  -> Upcoming
 *   status = done     -> Done (hidden from the overdue list)
 */
trait HasDueStatus
{
    public function dueStatus(): string
    {
        if ($this->status === 'done') {
            return 'Done';
        }

        $due = $this->dueDate();

        if ($due === null) {
            return 'No due date';
        }

        $today = Carbon::today();

        if ($due->lt($today)) {
            return 'Overdue';
        }

        if ($due->toDateString() === $today->toDateString()) {
            return 'Due today';
        }

        return 'Upcoming';
    }

    public function isOverdue(): bool
    {
        return $this->dueStatus() === 'Overdue';
    }

    public function isDueToday(): bool
    {
        return $this->dueStatus() === 'Due today';
    }
}
