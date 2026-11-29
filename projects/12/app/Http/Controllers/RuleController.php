<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Keyword;
use App\Models\MerchantCategory;
use App\Models\Rule;
use Illuminate\Http\RedirectResponse;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Policies & rules: scoring rules, fraud keywords, and merchant categories.
 * Editing is a paid feature (the PRD: paying users edit rules); a free team
 * can read the rules it was seeded with.
 */
class RuleController extends Controller
{
    public function index(Request $request): View
    {
        $team = Team::forUser($request->user());

        return view('rules/index', [
            'team' => $team,
            'rules' => $team->rules()->orderBy('id')->get(),
            'keywords' => $team->keywords()->orderBy('keyword')->get(),
            'categories' => $team->merchantCategories()->orderBy('status')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $team = $this->paidTeam($request);

        $validated = $request->validate([
            'condition_type' => ['required', 'string', 'in:amount_over_budget,amount_over_daily_limit,denied_category,fraud_keyword,amount_over_half_budget,allowed_category'],
            'condition_value' => ['nullable', 'string', 'max:100'],
            'score' => ['required', 'integer', 'min:0', 'max:200'],
            'action' => ['required', 'string', 'in:score,deny,limit'],
        ]);

        $rule = Rule::create($validated + ['team_id' => $team->id, 'enabled' => true]);

        $this->audit($request, $team, 'rule_added: '.$rule->condition_type.' +'.$rule->score);

        return redirect()->route('rules')->with('status', 'Rule added. Future requests use it.');
    }

    public function update(Request $request, Rule $rule): RedirectResponse
    {
        $team = $this->paidTeam($request);

        if ($rule->team_id !== $team->id) {
            abort(403, 'That rule belongs to another team.');
        }

        $validated = $request->validate([
            'condition_type' => ['required', 'string', 'in:amount_over_budget,amount_over_daily_limit,denied_category,fraud_keyword,amount_over_half_budget,allowed_category'],
            'condition_value' => ['nullable', 'string', 'max:100'],
            'score' => ['required', 'integer', 'min:0', 'max:200'],
            'action' => ['required', 'string', 'in:score,deny,limit'],
            'enabled' => ['boolean'],
        ]);

        $rule->update($validated);

        $this->audit($request, $team, 'rule_updated: '.$rule->condition_type.' now +'.$rule->score);

        return redirect()->route('rules')->with('status', 'Rule updated. Future requests use the new score.');
    }

    public function destroy(Request $request, Rule $rule): RedirectResponse
    {
        $team = $this->paidTeam($request);

        if ($rule->team_id !== $team->id) {
            abort(403, 'That rule belongs to another team.');
        }

        $rule->delete();

        $this->audit($request, $team, 'rule_deleted: '.$rule->condition_type);

        return redirect()->route('rules')->with('status', 'Rule deleted. Future requests ignore it.');
    }

    public function toggle(Request $request, Rule $rule): RedirectResponse
    {
        $team = $this->paidTeam($request);

        if ($rule->team_id !== $team->id) {
            abort(403, 'That rule belongs to another team.');
        }

        $rule->update(['enabled' => ! $rule->enabled]);

        $this->audit($request, $team, ($rule->enabled ? 'rule_enabled' : 'rule_disabled').': '.$rule->condition_type);

        return redirect()->route('rules')->with('status', $rule->enabled ? 'Rule enabled.' : 'Rule disabled — the engine skips it.');
    }

    public function addKeyword(Request $request): RedirectResponse
    {
        $team = $this->paidTeam($request);

        $validated = $request->validate([
            'keyword' => ['required', 'string', 'max:60'],
            'type' => ['required', 'string', 'in:fraud,allowed,denied'],
        ]);

        Keyword::create($validated + ['team_id' => $team->id, 'enabled' => true]);

        $this->audit($request, $team, 'keyword_added: '.$validated['keyword'].' ('.$validated['type'].')');

        return redirect()->route('rules')->with('status', 'Keyword added to the fraud scoring list.');
    }

    public function addCategory(Request $request): RedirectResponse
    {
        $team = $this->paidTeam($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'status' => ['required', 'string', 'in:allowed,denied'],
        ]);

        MerchantCategory::create($validated + ['team_id' => $team->id, 'enabled' => true]);

        $this->audit($request, $team, 'category_added: '.$validated['name'].' ('.$validated['status'].')');

        return redirect()->route('rules')->with('status', 'Merchant category added.');
    }

    private function paidTeam(Request $request)
    {
        $team = Team::forUser($request->user());

        if (! $team->isPaid()) {
            abort(403, 'Editing stored rules is a paid feature. Upgrade in Billing to add, edit, or disable rules.');
        }

        return $team;
    }

    private function audit(Request $request, $team, string $action): void
    {
        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => $action,
        ]);
    }
}
