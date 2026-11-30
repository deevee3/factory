<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\Transcript;
use App\Services\DocumentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The agent desk — staff-only (role agent or admin, enforced by the
 * `role:agent,admin` middleware). This is where a real human records what
 * happened on the call: status, transcript lines, outcome, needs-user, and
 * the receipt.
 */
class AgentDeskController extends Controller
{
    public function index(Request $request): View
    {
        $agent = $request->user();

        return view('agent.desk', [
            'assigned' => Task::where('assigned_agent_id', $agent->id)
                ->whereNotIn('status', ['completed', 'failed'])
                ->orderBy('created_at', 'desc')
                ->get(),
            'waiting' => Task::whereNull('assigned_agent_id')
                ->where('status', 'queued')
                ->orderBy('created_at')
                ->get(),
            'done' => Task::where('assigned_agent_id', $agent->id)
                ->whereIn('status', ['completed', 'failed'])
                ->orderBy('updated_at', 'desc')
                ->limit(10)
                ->get(),
        ]);
    }

    public function workbench(Request $request, Task $task): View
    {
        $this->canWork($request, $task);

        return view('agent.workbench', [
            'task' => $task,
            'alerts' => $task->alerts(),
            'expectedHold' => $task->expectedHoldSeconds(),
        ]);
    }

    /**
     * Claim an unassigned queued task.
     */
    public function assign(Request $request, Task $task): RedirectResponse
    {
        $agent = $request->user();

        if ($task->assigned_agent_id !== null && $task->assigned_agent_id !== $agent->id) {
            return redirect()->route('agent.desk')
                ->with('error', 'Another agent is already working this task.');
        }

        $task->update(['assigned_agent_id' => $agent->id]);

        TaskEvent::record($task, $agent, 'assignment', 'Assigned to '.$agent->name.' at the desk.');

        return redirect()->route('agent.workbench', $task)
            ->with('status', 'Task is yours. Make the call and record what happened.');
    }

    /**
     * Move the task through the lifecycle.
     */
    public function setStatus(Request $request, Task $task): RedirectResponse
    {
        $this->canWork($request, $task);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', Task::STATUSES)],
        ]);

        $task->update(['status' => $validated['status']]);

        TaskEvent::record($task, $request->user(), 'status', 'Status changed to '.$validated['status'].' by '.$request->user()->name.'.');

        return redirect()->route('agent.workbench', $task)
            ->with('status', 'Status: '.$validated['status']);
    }

    /**
     * Record one line of the call.
     */
    public function addTranscript(Request $request, Task $task): RedirectResponse
    {
        $this->canWork($request, $task);

        $validated = $request->validate([
            'line' => ['required', 'string', 'max:500'],
        ]);

        Transcript::create([
            'task_id' => $task->id,
            'line' => $validated['line'],
            'timestamp' => now(),
            'agent_id' => $request->user()->id,
        ]);

        if ($task->status === 'queued') {
            $task->update(['status' => 'in_progress']);
        }

        TaskEvent::record($task, $request->user(), 'transcript', 'Transcript line recorded.');

        return redirect()->route('agent.workbench', $task)
            ->with('status', 'Line added to the transcript.');
    }

    /**
     * Record the outcome of the call and the next-step checklist.
     */
    public function recordOutcome(Request $request, Task $task): RedirectResponse
    {
        $this->canWork($request, $task);

        $validated = $request->validate([
            'outcome' => ['required', 'string', 'max:500'],
            'next_steps' => ['nullable', 'string', 'max:1000'],
        ]);

        $task->update([
            'outcome' => $validated['outcome'],
            'next_steps' => $validated['next_steps'] ?? null,
            'status' => 'completed',
            'needs_user' => false,
            'needs_user_action' => null,
        ]);

        TaskEvent::record($task, $request->user(), 'outcome', 'Outcome recorded: '.$validated['outcome']);

        return redirect()->route('agent.workbench', $task)
            ->with('status', 'Outcome saved. The user sees it in the outcome inbox.');
    }

    /**
     * Flag that the user must do something before the agent can continue.
     */
    public function markNeedsUser(Request $request, Task $task): RedirectResponse
    {
        $this->canWork($request, $task);

        $validated = $request->validate([
            'needs_user_action' => ['required', 'string', 'max:200'],
        ]);

        $task->update([
            'needs_user' => true,
            'needs_user_action' => $validated['needs_user_action'],
            'status' => 'needs_user',
        ]);

        TaskEvent::record($task, $request->user(), 'needs_user',
            'Waiting on you: '.$validated['needs_user_action']);

        return redirect()->route('agent.workbench', $task)
            ->with('status', 'Flagged. The task now shows what you need from the user.');
    }

    /**
     * The agent could not complete the call. One credit goes back to the
     * user, and the refund is logged in the audit trail.
     */
    public function markFailed(Request $request, Task $task): RedirectResponse
    {
        $this->canWork($request, $task);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $owner = $task->user;

        if ($owner) {
            $owner->update(['credits' => $owner->credits + 1]);
        }

        $task->update([
            'status' => 'failed',
            'outcome' => 'Not completed: '.$validated['reason'],
        ]);

        TaskEvent::record($task, $request->user(), 'failure',
            'Call not completed: '.$validated['reason'].'. One credit returned to the user (refund eligible).');

        return redirect()->route('agent.workbench', $task)
            ->with('status', 'Task marked failed. The credit is back with the user.');
    }

    /**
     * Attach a receipt, confirmation, or bill PDF to the task.
     */
    public function attachDocument(Request $request, Task $task, DocumentStore $documents): RedirectResponse
    {
        $this->canWork($request, $task);

        $request->validate(['document' => ['required', 'file', 'max:8192']]);

        if (! $documents->store($task, $request->file('document'), $request->user())) {
            return redirect()->route('agent.workbench', $task)
                ->with('error', 'That file type is not accepted. HoldKeeper stores PDF, PNG, JPG, and TXT.');
        }

        return redirect()->route('agent.workbench', $task)
            ->with('status', 'Document attached.');
    }

    protected function canWork(Request $request, Task $task): void
    {
        if ($task->assigned_agent_id !== null && $task->assigned_agent_id !== $request->user()->id) {
            abort(403, 'This task is assigned to another agent.');
        }
    }
}
