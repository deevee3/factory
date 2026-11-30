<?php

namespace App\Http\Controllers;

use App\Models\AssistantResponse;
use App\Models\Audit;
use App\Models\AuditEvent;
use App\Models\Detail;
use App\Models\ForgetEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssistantController extends Controller
{
    /**
     * Assistant preview: the three controls (Ask me, Why did you use this?,
     * Forget this) and every reply this audit has produced.
     */
    public function preview(Request $request, Audit $audit): View
    {
        $this->ownedAudit($request, $audit);

        return view('audits.preview', [
            'audit' => $audit,
            'task' => $audit->latestTask(),
            'details' => $audit->details,
            'rules' => $audit->rules,
            'responses' => $audit->responses,
        ]);
    }

    /**
     * Ask me: apply the active rule whose keyword is in the task, store the
     * reply, and show it. If nothing matches, say so plainly.
     */
    public function ask(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        $task = $audit->latestTask();

        if (! $task) {
            return redirect()->route('audits.show', $audit)
                ->with('error', 'Add a sample task before asking the assistant anything.');
        }

        $rule = $audit->matchedRule($task);
        $detail = $rule ? $rule->details()->where('active', true)->first() : null;

        $reply = $rule ? $rule->reply_ask : 'No personal detail applies to this task, so nothing personal was used.';

        AssistantResponse::create([
            'audit_id' => $audit->id,
            'task_id' => $task->id,
            'detail_id' => $detail?->id,
            'action' => 'ask',
            'reply' => $reply,
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'assistant_ask',
            'payload' => ['text' => $reply, 'detail' => $detail?->detail],
        ]);

        return redirect()->route('audits.preview', $audit)
            ->with('status', $reply);
    }

    /**
     * Why did you use this? Return the stored rule trace: keyword, detail,
     * task, and time.
     */
    public function why(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        $detail = $audit->details()->where('active', true)->latest('id')->first();
        $task = $audit->latestTask();

        if (! $detail) {
            AssistantResponse::create([
                'audit_id' => $audit->id,
                'task_id' => $task?->id,
                'detail_id' => null,
                'action' => 'why',
                'reply' => 'No personal detail is active in this audit, so there is nothing to explain.',
            ]);

            return redirect()->route('audits.preview', $audit)
                ->with('status', 'No personal detail is active in this audit.');
        }

        $rule = $detail->rule;

        $reply = $rule ? $rule->reply_why : 'This detail has no rule attached to it.';

        AssistantResponse::create([
            'audit_id' => $audit->id,
            'task_id' => $task?->id,
            'detail_id' => $detail->id,
            'action' => 'why',
            'reply' => $reply,
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'assistant_why',
            'payload' => ['text' => $reply, 'detail' => $detail->detail],
        ]);

        return redirect()->route('audits.preview', $audit)
            ->with('status', $reply);
    }

    /**
     * Forget this: the detail is removed from the audit state and the removal
     * is recorded. The rule itself is never deleted — removal is not deletion.
     */
    public function forget(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        $validated = $request->validate([
            'detail_id' => ['required', 'integer'],
        ]);

        $detail = Detail::where('id', $validated['detail_id'])
            ->where('audit_id', $audit->id)
            ->firstOrFail();

        if (! $detail->active) {
            return redirect()->route('audits.preview', $audit)
                ->with('error', '"'.$detail->detail.'" is already removed from this audit.');
        }

        $detail->update(['active' => false]);

        ForgetEvent::create([
            'audit_id' => $audit->id,
            'detail_id' => $detail->id,
            'forgotten_at' => now(),
        ]);

        AssistantResponse::create([
            'audit_id' => $audit->id,
            'task_id' => $audit->latestTask()?->id,
            'detail_id' => $detail->id,
            'action' => 'forget',
            'reply' => 'Removed "'. $detail->detail .'" from this audit. The next answer uses no personal detail.',
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'detail_removed',
            'payload' => ['text' => 'Removed "'.$detail->detail.'" from this audit.', 'detail' => $detail->detail],
        ]);

        return redirect()->route('audits.preview', $audit)
            ->with('status', 'Removed "'.$detail->detail.'". The next answer uses no personal detail.');
    }

    protected function ownedAudit(Request $request, Audit $audit): void
    {
        if ($audit->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
