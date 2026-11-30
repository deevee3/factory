<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Task::where('user_id', $user->id);

        if ($request->query('status') && $request->query('status') !== 'all') {
            $query->where('status', $request->query('status'));
        }

        return view('tasks/index', [
            'user' => $user,
            'tasks' => $query->orderBy('due_at').get(),
            'status' => $request->query('status', 'all'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'due_at' => ['nullable', 'date'],
            'priority' => ['nullable', 'in:low,medium,high'],
        ]);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'due_at' => $validated['due_at'] ?? null,
            'priority' => $validated['priority'] ?? 'medium',
            'status' => 'open',
        ]);

        Action::record($user, 'task', 'created', ['task' => $task->title]);

        return redirect()->route('tasks.index')->with('status', 'Task added: '.$task->title.'.');
    }

    public function complete(Task $task): RedirectResponse
    {
        abort_if($task->user_id !== Auth::id(), 404);

        $task->update(['status' => 'done']);

        Action::record(Auth::user(), 'task', 'completed', ['task' => $task->title]);

        return redirect()->route('tasks.index')->with('status', 'Completed: '.$task->title.'.');
    }

    public function snooze(Request $request, Task $task): RedirectResponse
    {
        abort_if($task->user_id !== Auth::id(), 404);

        $validated = $request->validate([
            'hours' => ['required', 'integer', 'min:1', 'max:168'],
        ]);

        $task->update(['due_at' => now()->addHours($validated['hours']), 'status' => 'open']);

        Action::record(Auth::user(), 'snooze', 'scheduled', [
            'task' => $task->title,
            'until' => $task->due_at->toIso8601String(),
        ]);

        return redirect()->route('tasks.index')->with('status', 'Snoozed '.$task->title.' for '.$validated['hours'].' h.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        abort_if($task->user_id !== Auth::id(), 404);

        $title = $task->title;
        $task->delete();

        Action::record(Auth::user(), 'task', 'deleted', ['task' => $title]);

        return redirect()->route('tasks.index')->with('status', 'Deleted task: '.$title.'.');
    }
}
