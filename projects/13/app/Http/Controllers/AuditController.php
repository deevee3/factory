<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\AuditSample;
use App\Models\AuditTask;
use App\Models\ExitPlan;
use App\Services\AuditScoring;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    /**
     * The 7-day task table. With no audit yet this page is the "start an
     * audit" form; once one exists it is the table plus Add / Save / Export.
     */
    public function index(Request $request): View
    {
        return view('audit', [
            'audit' => Audit::latestForUser($request->user()),
            'days' => range(1, 7),
        ]);
    }

    public function show(Request $request, Audit $audit): View
    {
        $this->ownedAudit($request, $audit);

        return view('audit', [
            'audit' => $audit,
            'days' => range(1, 7),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'week_start' => ['nullable', 'date'],
        ]);

        $audit = Audit::create([
            'user_id' => $request->user()->id,
            'week_start' => $validated['week_start'] ?? now(),
            'status' => 'draft',
        ]);

        return redirect()->route('audit.show', $audit)
            ->with('status', 'Audit started. Add the tasks you actually did this week.');
    }

    /**
     * Add task saves to the shared database, storing the theater pattern the
     * task text matches and the score its category carries.
     */
    public function addTask(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        $validated = $request->validate([
            'day' => ['required', 'integer', 'min:1', 'max:7'],
            'task_text' => ['required', 'string', 'max:500'],
            'category' => ['required', 'string', 'in:real,theater,unclear'],
        ]);

        AuditTask::createForAudit(
            $audit,
            (int) $validated['day'],
            trim($validated['task_text']),
            $validated['category']
        );

        return redirect()->route('audit.show', $audit)
            ->with('status', 'Task added.');
    }

    public function deleteTask(Request $request, Audit $audit, AuditTask $task): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        if ($task->audit_id !== $audit->id) {
            return redirect()->route('audit.show', $audit)
                ->with('error', 'That task does not belong to this audit.');
        }

        $task->delete();

        return redirect()->route('audit.show', $audit)
            ->with('status', 'Task removed.');
    }

    /**
     * Save audit: compute the fake-work score and the top patterns, store them
     * on the audit row.
     */
    public function save(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        if ($audit->tasks()->count() === 0) {
            return redirect()->route('audit.show', $audit)
                ->with('error', 'Add at least one task before saving the audit.');
        }

        $audit->score();

        return redirect()->route('audit.show', $audit)
            ->with('status', 'Audit saved. Fake-work score: '.$audit->fresh()->fake_work_score.'%.');
    }

    /**
     * Export creates the exit plan draft from the scored audit.
     */
    public function export(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        if ($audit->tasks()->count() === 0) {
            return redirect()->route('audit.show', $audit)
                ->with('error', 'Add at least one task before creating an exit plan.');
        }

        $plan = ExitPlan::fromAudit($audit, $request->user());

        return redirect()->route('exit-plan.show', $plan)
            ->with('status', 'Exit plan draft created. Unlock it for $99 to export the full plan.');
    }

    protected function ownedAudit(Request $request, Audit $audit): void
    {
        if ($audit->user_id !== $request->user()->id) {
            abort(404, 'That audit is not yours.');
        }
    }
}
