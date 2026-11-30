<?php

namespace App\Http\Controllers;

use App\Models\Scenario;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Services\DocumentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * New task form: title, category, provider, phone number, account number,
     * desired outcome, constraints, notes, and an optional document.
     */
    public function create(): View
    {
        return view('tasks.create', [
            'scenarios' => Scenario::all(),
        ]);
    }

    public function store(Request $request, DocumentStore $documents): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'in:gym,medical,internet,other'],
            'provider' => ['required', 'string', 'max:120'],
            'phone_number' => ['required', 'string', 'max:40'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'desired_outcome' => ['nullable', 'string', 'max:500'],
            'constraints' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'document' => ['nullable', 'file', 'max:8192'],
        ]);

        $data = $validated;
        unset($data['document']);

        $task = Task::create($data + ['user_id' => $request->user()->id, 'status' => 'draft']);

        TaskEvent::record($task, $request->user(), 'status', 'Task created as a draft.');

        if ($request->hasFile('document')) {
            if (! $documents->store($task, $request->file('document'), $request->user())) {
                return redirect()->route('tasks.show', $task)
                    ->with('error', 'That file type is not accepted. HoldKeeper stores PDF, PNG, JPG, and TXT.');
            }
        }

        return redirect()->route('tasks.show', $task)
            ->with('status', 'Task created. Add a call credit and submit it to put an agent on the line.');
    }

    public function show(Request $request, Task $task): View
    {
        $this->ownTask($request, $task);

        return view('tasks.show', [
            'task' => $task,
            'alerts' => $task->alerts(),
            'expectedHold' => $task->expectedHoldSeconds(),
        ]);
    }

    public function edit(Request $request, Task $task): View
    {
        $this->ownTask($request, $task);

        return view('tasks.edit', [
            'task' => $task,
            'scenarios' => Scenario::all(),
        ]);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->ownTask($request, $task);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'in:gym,medical,internet,other'],
            'provider' => ['required', 'string', 'max:120'],
            'phone_number' => ['required', 'string', 'max:40'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'desired_outcome' => ['nullable', 'string', 'max:500'],
            'constraints' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $task->update($validated);

        TaskEvent::record($task, $request->user(), 'task', 'Task details updated.');

        return redirect()->route('tasks.show', $task)
            ->with('status', 'Task updated.');
    }

    /**
     * Submit a draft for review. Needs a provider phone number and a credit;
     * otherwise the user is told exactly what is missing.
     */
    public function submit(Request $request, Task $task): RedirectResponse
    {
        $this->ownTask($request, $task);
        $user = $request->user();

        if (trim($task->phone_number) === '') {
            TaskEvent::record($task, $user, 'status', 'Submission blocked: no provider phone number on the task.');

            return redirect()->route('tasks.show', $task)
                ->with('error', 'Add the provider phone number before submitting — an agent cannot call without it.');
        }

        if (! $user->hasCredits()) {
            TaskEvent::record($task, $user, 'status', 'Submission blocked: no call credits.');

            return redirect()->route('billing')
                ->with('error', 'This task needs one call credit. Pay $5 per call or subscribe for $19/month, then submit again.');
        }

        $task->submit($user);

        return redirect()->route('tasks.show', $task)
            ->with('status', 'Submitted. A human agent is on the queue for this task.');
    }

    /**
     * Approve or reject an offer the agent recorded.
     */
    public function decide(Request $request, Task $task): RedirectResponse
    {
        $this->ownTask($request, $task);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approve,reject'],
        ]);

        if (! $task->offerAwaitingDecision()) {
            return redirect()->route('tasks.show', $task)
                ->with('error', 'There is no offer on this task to approve or reject yet.');
        }

        $task->update([
            'needs_user' => false,
            'needs_user_action' => null,
            'status' => 'in_progress',
        ]);

        TaskEvent::record($task, $request->user(), 'decision',
            'You '.($validated['decision'] === 'approve' ? 'approved' : 'rejected').' the offer. The agent continues with that answer.');

        return redirect()->route('tasks.show', $task)
            ->with('status', 'Decision recorded: '.$validated['decision']);
    }

    /**
     * Close the task from the user's side.
     */
    public function resolve(Request $request, Task $task): RedirectResponse
    {
        $this->ownTask($request, $task);

        if ($task->status === 'completed') {
            return redirect()->route('tasks.show', $task)
                ->with('status', 'This task is already marked resolved.');
        }

        $task->update(['status' => 'completed']);

        TaskEvent::record($task, $request->user(), 'status', 'You marked this task resolved.');

        return redirect()->route('tasks.show', $task)
            ->with('status', 'Task closed. The outcome and receipts stay in your outcome inbox.');
    }

    /**
     * Retry a task an agent could not complete.
     */
    public function retry(Request $request, Task $task): RedirectResponse
    {
        $this->ownTask($request, $task);

        if ($task->status !== 'failed') {
            return redirect()->route('tasks.show', $task)
                ->with('error', 'Only a failed task can be retried.');
        }

        $task->update(['status' => 'draft']);

        TaskEvent::record($task, $request->user(), 'status', 'Task reopened for another attempt.');

        return redirect()->route('tasks.show', $task)
            ->with('status', 'Task reopened. Submit it again when you are ready.');
    }

    protected function ownTask(Request $request, Task $task): void
    {
        if (! $task->isOwnedBy($request->user())) {
            abort(404, 'That task is not yours.');
        }
    }
}
