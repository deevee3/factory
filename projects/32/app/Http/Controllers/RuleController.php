<?php

namespace App\Http\Controllers;

use App\Models\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RuleController extends Controller
{
    /**
     * Trigger rules page: list the stored rules so Maya can switch a rule off
     * or change its severity.
     */
    public function index(): View
    {
        return view('rules.index', [
            'rules' => Rule::orderByDesc('severity')->get(),
        ]);
    }

    /**
     * Save a rule change to the shared database.
     */
    public function update(Request $request, Rule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'severity' => ['required', 'integer', 'min:1', 'max:10'],
            'active' => ['required', 'boolean'],
        ]);

        $rule->update([
            'severity' => $validated['severity'],
            'active' => (bool) $validated['active'],
        ]);

        return redirect()->route('rules.index')
            ->with('status', 'Rule "'.($rule->trigger_type).'" saved (severity '.$rule->severity.', '.($rule->active ? 'active' : 'inactive').').');
    }
}
