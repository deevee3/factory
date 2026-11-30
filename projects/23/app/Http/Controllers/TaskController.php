<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    private const CATEGORIES = [
        'Medication',
        'Appointment',
        'Household',
        'Finances',
        'Emotional support',
    ];

    public function index(Request $request): View
    {
        $workspace = $request->user()->ensureWorkspace();

        return view('tasks.index', [
            'workspace' => $workspace,
            'tasks' => $workspace->tasks()->orderBy('due_date')->get(),
            'helpers' => $workspace->helpers()->orderBy('name')->get(),
            'categories' => self::CATEGORIES,
            'isPaid' => $request->user()->isPaid(),
        ]);
    }

    public function show(Request $request, Task $task): View
    {
        $workspace = $this->workspaceTask($request, $task)->workspace;

        return view('tasks.edit', [
            'task' => $task,
            'workspace' => $workspace,
            'helpers' => $workspace->helpers()->orderBy('name')->get(),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $workspace = $user->ensureWorkspace();

        if (! $user->isPaid() && $workspace->tasks()->count() >= Task::FREE_TASK_LIMIT) {
            return redirect()->back()
                ->with('error', 'The free plan holds up to '.Task::FREE_TASK_LIMIT.' tasks. Subscribe to the Family Plan to add more.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'due_date' => ['required', 'date'],
            'category' => ['nullable', 'string', Rule::in(self::CATEGORIES)],
            'assigned_helper_id' => ['nullable', 'integer', Rule::exists('careloop_helpers', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        // No category chosen? The keyword map classifies the title.
        $validated['category'] = $validated['category'] ?? Task::classify($validated['title']);
        $validated['workspace_id'] = $workspace->id;

        Task::create($validated);

        return redirect()->back()->with('status', 'Task added.');
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->workspaceTask($request, $task);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'due_date' => ['required', 'date'],
            'category' => ['nullable', 'string', Rule::in(self::CATEGORIES)],
            'assigned_helper_id' => ['nullable', 'integer', Rule::exists('careloop_helpers', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', Rule::in(['open', 'done'])],
        ]);

        $validated['category'] = $validated['category'] ?? Task::classify($validated['title']);

        $task->update($validated);

        return redirect()->route('tasks')->with('status', 'Task updated.');
    }

    public function markDone(Request $request, Task $task): RedirectResponse
    {
        $this->workspaceTask($request, $task);

        $task->update(['status' => 'done']);

        return redirect()->back()->with('status', 'Task marked done.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->workspaceTask($request, $task);

        $task->delete();

        return redirect()->route('tasks')->with('status', 'Task deleted.');
    }

    /**
     * Only the signed-in user's own household may touch a task.
     */
    private function workspaceTask(Request $request, Task $task): Task
    {
        $workspace = $request->user()->ensureWorkspace();

        if ($task->workspace_id !== $workspace->id) {
            abort(404);
        }

        return $task;
    }
}
