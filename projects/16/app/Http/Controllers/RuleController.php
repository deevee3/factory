<?php

namespace App\Http\Controllers;

use App\Models\Rule;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The co-op's rules live in lobster_rules. Only the project owner/admin (the
 * role flagged in lobster_profiles.role) may change them; every fisherman's
 * recommendations come from these stored rows.
 */
class RuleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('rules', [
            'rules' => Rule::orderBy('priority')->get(),
            'weatherOptions' => Trip::WEATHERS,
            'gearOptions' => Trip::GEAR_ISSUES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $rule = Rule::create($this->validated($request));

        return redirect()->route('rules.index')
            ->with('status', 'Rule #'.$rule->id.' added to the co-op rule table.');
    }

    public function update(Request $request, Rule $rule): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $rule->update($this->validated($request));

        return redirect()->route('rules.index')
            ->with('status', 'Rule #'.$rule->id.' updated. The next trip logged uses it.');
    }

    public function destroy(Request $request, Rule $rule): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $rule->delete();

        return redirect()->route('rules.index')
            ->with('status', 'Rule #'.$rule->id.' removed.');
    }

    protected function authorizeAdmin(Request $request): void
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Only the project owner/admin can manage the co-op rules.');
        }
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'weather_condition' => ['nullable', 'string', 'in:clear,rain_wind'],
            'catch_min' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'catch_max' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'gear_issue_condition' => ['nullable', 'string', 'max:60'],
            'market_price_min' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'market_price_max' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'recommendation_text' => ['required', 'string', 'max:500'],
            'risk_warning' => ['nullable', 'string', 'max:120'],
            'estimated_savings' => ['required', 'integer', 'min:0', 'max:10000'],
            'priority' => ['required', 'integer', 'min:1', 'max:50'],
        ]);
    }
}
