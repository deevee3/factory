<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\AuditEvent;
use App\Models\Detail;
use App\Models\Rule;
use App\Models\SampleTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    /**
     * Create an audit. Free plans get exactly one; the audit starts with the
     * PRD's sample rule so the Ask/Why/Forget loop works from the first run.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();

        if (! $user->canCreateAudit()) {
            return redirect()->route('dashboard')
                ->with('error', 'The Free plan includes one audit. Upgrade to Audit Pilot or Team Audit to run more.');
        }

        $audit = Audit::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'status' => 'active',
        ]);

        $rule = Rule::create(array_merge(Rule::SAMPLE, ['audit_id' => $audit->id]));

        Detail::create([
            'audit_id' => $audit->id,
            'rule_id' => $rule->id,
            'detail' => $rule->detail,
            'active' => true,
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'audit_created',
            'payload' => ['text' => 'Audit "'. $audit->name .'" created with the sample rule ("'.$rule->keyword.'").'],
        ]);

        return redirect()->route('audits.show', $audit)
            ->with('status', 'Audit created. Add a sample task and run the controls.');
    }

    /**
     * Audit workspace: name, sample tasks, rules, and links to every page
     * of this audit.
     */
    public function show(Request $request, Audit $audit): View
    {
        $this->ownedAudit($request, $audit);

        return view('audits.show', [
            'audit' => $audit,
            'plan' => $request->user()->plan(),
            'task' => $audit->latestTask(),
            'trail' => $audit->trail(),
        ]);
    }

    /**
     * Sample tasks page.
     */
    public function tasks(Request $request, Audit $audit): View
    {
        $this->ownedAudit($request, $audit);

        return view('audits.tasks', [
            'audit' => $audit,
            'tasks' => $audit->tasks,
        ]);
    }

    public function update(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $audit->update(['name' => $validated['name']]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'audit_renamed',
            'payload' => ['text' => 'Audit renamed to "'. $audit->name .'".', 'name' => $audit->name],
        ]);

        return redirect()->route('audits.show', $audit)->with('status', 'Audit updated.');
    }

    public function addTask(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        $validated = $request->validate([
            'task_text' => ['required', 'string', 'max:500'],
        ]);

        $task = SampleTask::create([
            'audit_id' => $audit->id,
            'task_text' => $validated['task_text'],
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'task_added',
            'payload' => ['text' => 'Sample task added: "'. $task->task_text .'"', 'task' => $task->task_text],
        ]);

        return redirect()->route('audits.show', $audit)->with('status', 'Sample task added.');
    }

    public function removeTask(Request $request, SampleTask $task): RedirectResponse
    {
        $this->ownedAudit($request, $task->audit);

        $text = $task->task_text;
        $auditId = $task->audit_id;
        $task->delete();

        AuditEvent::create([
            'audit_id' => $auditId,
            'event_type' => 'task_deleted',
            'payload' => ['text' => 'Sample task removed: "'. $text .'"'],
        ]);

        return redirect()->route('audits.show', $auditId)->with('status', 'Sample task removed.');
    }

    /**
     * Audit rows are scoped by user_id: nobody can read or change another
     * user's audit.
     */
    protected function ownedAudit(Request $request, Audit $audit): void
    {
        if ($audit->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
