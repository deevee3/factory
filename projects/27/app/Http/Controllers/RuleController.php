<?php

namespace App\Http\Controllers;

use App\Models\Rule;
use App\Models\Scenario;
use App\Models\TaskEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Rule editor — admin only (`role:admin` middleware). Staff change keyword
 * rules, scenario outcomes, hold seconds, and needs-user alerts here, with no
 * redeploy: the task detail page reads these rows.
 */
class RuleController extends Controller
{
    public function index(): View
    {
        return view('rules', [
            'rules' => Rule::orderBy('id')->get(),
            'scenarios' => Scenario::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'keyword' => ['required', 'string', 'max:60'],
            'scenario' => ['nullable', 'string', 'max:120'],
            'hold_seconds' => ['required', 'integer', 'min:0'],
            'outcome' => ['nullable', 'string', 'max:200'],
            'needs_user' => ['nullable', 'string', 'max:200'],
            'alert_rule' => ['required', 'string', 'in:'.implode(',', Rule::ALERT_RULES)],
        ]);

        $rule = Rule::create($validated + ['created_at' => now()]);

        TaskEvent::record(null, $request->user(), 'rule',
            'Rule added: "'.$rule->keyword.'" ('.$rule->alert_rule.').');

        return redirect()->route('rules.index')
            ->with('status', 'Rule added. Tasks using that keyword pick it up immediately.');
    }

    public function update(Request $request, Rule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'keyword' => ['required', 'string', 'max:60'],
            'scenario' => ['nullable', 'string', 'max:120'],
            'hold_seconds' => ['required', 'integer', 'min:0'],
            'outcome' => ['nullable', 'string', 'max:200'],
            'needs_user' => ['nullable', 'string', 'max:200'],
            'alert_rule' => ['required', 'string', 'in:'.implode(',', Rule::ALERT_RULES)],
        ]);

        $rule->update($validated);

        TaskEvent::record(null, $request->user(), 'rule',
            'Rule #'.$rule->id.' updated: "'.$rule->keyword.'".');

        return redirect()->route('rules.index')
            ->with('status', 'Rule saved.');
    }

    public function destroy(Request $request, Rule $rule): RedirectResponse
    {
        $rule->delete();

        TaskEvent::record(null, $request->user(), 'rule', 'Rule #'.$rule->id.' removed.');

        return redirect()->route('rules.index')
            ->with('status', 'Rule removed.');
    }

    public function updateScenario(Request $request, Scenario $scenario): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'keywords' => ['required', 'string', 'max:200'],
            'hold_seconds' => ['required', 'integer', 'min:0'],
            'outcome' => ['required', 'string', 'max:200'],
            'needs_user' => ['nullable', 'string', 'max:200'],
            'transcript_seed' => ['nullable', 'string', 'max:1000'],
        ]);

        $scenario->update($validated);

        TaskEvent::record(null, $request->user(), 'scenario',
            'Scenario "'.$validated['name'].'" updated.');

        return redirect()->route('rules.index')
            ->with('status', 'Scenario saved.');
    }
}
