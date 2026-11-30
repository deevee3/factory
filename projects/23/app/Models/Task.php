<?php

namespace App\Models;

use App\Models\Concerns\HasDueStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasDueStatus;

    /**
     * Free plan allowance from the PRD (paid plans are unlimited).
     */
    public const FREE_TASK_LIMIT = 5;

    protected $table = 'careloop_tasks';

    protected $fillable = [
        'workspace_id',
        'title',
        'category',
        'due_date',
        'status',
        'assigned_helper_id',
        'notes',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    public function helper(): BelongsTo
    {
        return $this->belongsTo(Helper::class, 'assigned_helper_id');
    }

    protected function dueDate(): ?Carbon
    {
        return $this->due_date;
    }

    /**
     * Score this task with the careloop_next_action_signals rules.
     */
    public function score(array $signals): int
    {
        $status = $this->dueStatus();

        return ($status === 'Overdue' ? ($signals['overdue'] ?? 10) : 0)
            + ($status === 'Due today' ? ($signals['due_today'] ?? 5) : 0)
            + ($this->category === 'Medication' ? ($signals['medication'] ?? 4) : 0)
            + ($this->category === 'Appointment' ? ($signals['appointment'] ?? 3) : 0)
            + (in_array($this->category, ['Household', 'Finances'], true) ? ($signals['household_or_financial'] ?? 2) : 0)
            + ($this->assigned_helper_id ? ($signals['assigned'] ?? 1) : ($signals['unassigned'] ?? 0));
    }

    /**
     * Classify a task from its title using the keyword map, when no
     * category was given.
     */
    public static function classify(string $title): ?string
    {
        return CategoryKeyword::categoryFor($title);
    }
}
