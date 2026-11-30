<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Workspace extends Model
{
    /**
     * One caregiving household per signed-in user (careloop_workspaces).
     */
    protected $table = 'careloop_workspaces';

    protected $fillable = [
        'user_id',
        'parent_name',
        'workspace_name',
    ];

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'workspace_id');
    }

    public function medications(): HasMany
    {
        return $this->hasMany(Medication::class, 'workspace_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'workspace_id');
    }

    public function helpers(): HasMany
    {
        return $this->hasMany(Helper::class, 'workspace_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(CareNote::class, 'workspace_id');
    }

    /**
     * Open tasks only — done tasks are shown in the completed list.
     */
    public function openTasks(): Collection
    {
        return $this->tasks()->where('status', '!=', 'done')->get();
    }

    /**
     * The task with the highest score from careloop_next_action_signals.
     * Ties are broken by the earliest due date. Null when there are no tasks.
     */
    public function nextAction(): ?Task
    {
        $tasks = $this->openTasks();

        if ($tasks->isEmpty()) {
            return null;
        }

        $signals = NextActionSignal::scores();

        return $tasks->sort(function (Task $a, Task $b) use ($signals) {
            $scoreDiff = $b->score($signals) - $a->score($signals);

            if ($scoreDiff !== 0) {
                return $scoreDiff;
            }

            $dateDiff = $a->due_date <=> $b->due_date;

            return $dateDiff !== 0 ? $dateDiff : $a->id <=> $b->id;
        })->first();
    }

    /**
     * The plain-text care summary the Summary page copies (PRD rule).
     * A free plan gets the short summary; a paid plan gets the full export
     * with medications, appointments, and care notes.
     */
    public function summary(bool $full = false): string
    {
        $tasks = $this->openTasks();

        $overdue = $tasks->filter(fn (Task $task) => $task->isOverdue())->pluck('title');
        $dueToday = $tasks->filter(fn (Task $task) => $task->isDueToday())->pluck('title');

        $assigned = $tasks->filter(fn (Task $task) => $task->assigned_helper_id !== null)
            ->map(fn (Task $task) => ($task->helper->name ?? 'Unassigned').' - '.$task->title);

        $next = $this->nextAction();

        $lines = [
            'Care summary for '.$this->parent_name.':',
            'Overdue: '.($overdue->isEmpty() ? 'none' : implode(', ', $overdue->all())).'.',
            'Due today: '.($dueToday->isEmpty() ? 'none' : implode(', ', $dueToday->all())).'.',
            'Assigned: '.($assigned->isEmpty() ? 'none' : implode('; ', $assigned->all())).'.',
            'Next action: '.($next ? $next->title : 'No next action yet').'.',
        ];

        if ($full) {
            $medications = $this->medications()->where('status', '!=', 'done')->get();
            $appointments = $this->appointments()->where('status', '!=', 'done')->get();
            $notes = $this->notes()->get();

            $medicationLines = $medications->map(
                fn (Medication $medication) => $medication->medication_name
                    .' ('.($medication->dose ?? 'no dose').', '
                    .($medication->frequency ?? 'as needed').', refill '.$medication->dueStatus().')'
            )->all();

            $appointmentLines = $appointments->map(
                fn (Appointment $appointment) => $appointment->provider
                    .' on '.$appointment->date->toDateString()
                    .($appointment->time ? ' at '.$appointment->time : '')
            )->all();

            $lines[] = 'Medications: '.($medicationLines === [] ? 'none' : implode('; ', $medicationLines)).'.';
            $lines[] = 'Appointments: '.($appointmentLines === [] ? 'none' : implode('; ', $appointmentLines)).'.';
            $lines[] = 'Notes: '.($notes->isEmpty() ? 'none' : implode('; ', $notes->map(fn (CareNote $note) => $note->body)->all())).'.';
        }

        return implode("\n", $lines);
    }
}
