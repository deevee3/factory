<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\AuditEvent;
use App\Models\Detail;
use App\Models\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RuleController extends Controller
{
    /**
     * Rules editor: every personal-detail rule for this audit.
     */
    public function index(Request $request, Audit $audit): View
    {
        $this->ownedAudit($request, $audit);

        return view('audits.rules', [
            'audit' => $audit,
            'rules' => $audit->rules,
            'plan' => $request->user()->plan(),
        ]);
    }

    /**
     * Add a rule. Rule creation needs a paid plan; the sample rule every audit
     * starts with is editable on every plan (PRD: free users may not add custom
     * rules beyond the sample rule).
     */
    public function store(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        if (! $request->user()->isPaid()) {
            return redirect()->route('audits.rules', $audit)
                ->with('error', 'Custom rules need the Audit Pilot or Team Audit plan. The sample rule is still editable.');
        }

        $rule = Rule::create(array_merge($this->validated($request), ['audit_id' => $audit->id]));

        Detail::create([
            'audit_id' => $audit->id,
            'rule_id' => $rule->id,
            'detail' => $rule->detail,
            'active' => true,
        ]);

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'rule_added',
            'payload' => ['text' => 'Rule added: if the task contains "'. $rule->keyword .'", use "'. $rule->detail .'"', 'detail' => $rule->detail],
        ]);

        return redirect()->route('audits.rules', $audit)->with('status', 'Rule added.');
    }

    public function update(Request $request, Rule $rule): RedirectResponse
    {
        $this->ownedAudit($request, $rule->audit);

        $rule->update($this->validated($request));

        // Keep the detail state in step with the rule that produced it.
        $rule->details()->update(['detail' => $rule->detail]);

        AuditEvent::create([
            'audit_id' => $rule->audit_id,
            'event_type' => 'rule_updated',
            'payload' => ['text' => 'Rule updated: "'. $rule->keyword .'" now states "'. $rule->detail .'"', 'detail' => $rule->detail],
        ]);

        return redirect()->route('audits.rules', $rule->audit_id)->with('status', 'Rule updated.');
    }

    public function destroy(Request $request, Rule $rule): RedirectResponse
    {
        $this->ownedAudit($request, $rule->audit);

        $auditId = $rule->audit_id;
        $detail = $rule->detail;
        $rule->delete();

        AuditEvent::create([
            'audit_id' => $auditId,
            'event_type' => 'rule_deleted',
            'payload' => ['text' => 'Rule removed; its detail "'. $detail .'" is no longer part of this audit.', 'detail' => $detail],
        ]);

        return redirect()->route('audits.rules', $auditId)->with('status', 'Rule removed, and its detail with it.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'keyword' => ['required', 'string', 'max:120'],
            'detail' => ['required', 'string', 'max:120'],
            'reply_ask' => ['required', 'string', 'max:500'],
            'reply_why' => ['required', 'string', 'max:500'],
        ]);
    }

    protected function ownedAudit(Request $request, Audit $audit): void
    {
        if ($audit->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
