<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The family dashboard: parent profile, due list, next action, quick add.
     * Due status and the next action come from the rule tables.
     */
    public function index(): View
    {
        $user = Auth::user();
        $workspace = $user->ensureWorkspace();

        $openTasks = $workspace->openTasks();

        return view('dashboard', [
            'user' => $user,
            'workspace' => $workspace,
            'nextAction' => $workspace->nextAction(),
            'overdue' => $openTasks->filter(fn (Task $task) => $task->isOverdue()),
            'dueToday' => $openTasks->filter(fn (Task $task) => $task->isDueToday()),
            'upcoming' => $openTasks->filter(fn (Task $task) => $task->dueStatus() === 'Upcoming'),
            'completed' => $workspace->tasks()->where('status', 'done')->orderByDesc('updated_at')->get(),
            'medications' => $workspace->medications()->where('status', '!=', 'done')->orderBy('refill_due_date')->get(),
            'appointments' => $workspace->appointments()->where('status', '!=', 'done')->orderBy('date')->get(),
            'helpers' => $workspace->helpers()->orderBy('name')->get(),
            'taskCount' => $workspace->tasks()->count(),
            'isPaid' => $user->isPaid(),
            'freeLimit' => Task::FREE_TASK_LIMIT,
        ]);
    }
}
