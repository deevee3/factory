<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\Rule;
use App\Models\RuleRun;
use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RuleController extends Controller
{
    /**
     * The rule table and keyword map.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('rules/index', [
            'user' => $user,
            'rules' => Rule::where('user_id', $user->id)->orderBy('score', 'desc')->get(),
            'runs' => RuleRun::where('user_id', $user->id)->orderBy('started_at', 'desc')->limit(10)->get(),
        ]);
    }

    public function toggle(Rule $rule): RedirectResponse
    {
        abort_if($rule->user_id !== Auth::id(), 404);

        $rule->update(['enabled' => ! $rule->enabled]);

        Action::record(Auth::user(), 'rule', $rule->enabled ? 'enabled' : 'disabled', ['rule' => $rule->name]);

        return redirect()->route('rules.index')->with('status', 'Rule "'.$rule->name.'" is now '.($rule->enabled ? 'enabled' : 'disabled').'.');
    }

    /**
     * Edit the rule: name, score, keywords, time window, and the suggested
     * action. The keyword map keeps the sources so the engine still knows which
     * rows to scan. Saving re-runs the rules for this user.
     */
    public function update(Request $request, Rule $rule): RedirectResponse
    {
        abort_if($rule->user_id !== Auth::id(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'score' => ['required', 'integer', 'min:1', 'max:10'],
            'keywords' => ['required', 'string', 'max:255'],
            'within_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'suggestion' => ['required', 'string', 'max:255'],
        ]);

        $keywords = array_values(array_filter(
            array_map('trim', explode(',', strtolower($validated['keywords'])))
        ));

        $rule->update([
            'name' => $validated['name'],
            'score' => $validated['score'],
            'suggestion' => $validated['suggestion'],
            'keyword_map' => [
                'any_of' => $keywords,
                'all_of' => $rule->keyword_map['all_of'] ?? [],
                'sources' => $rule->keyword_map['sources'] ?? ['inbox', 'calendar', 'tasks'],
                'within_hours' => $validated['within_hours'] ?? null,
            ],
        ]);

        Action::record(Auth::user(), 'rule', 'updated', [
            'rule' => $rule->name,
            'score' => $rule->score,
            'keywords' => $keywords,
        ]);

        $created = (new RuleEngine())->run(Auth::user());

        return redirect()->route('rules.index')
            ->with('status', 'Rule saved and re-run — '.$created.' new suggestion(s).');
    }
}
