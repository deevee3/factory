<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\KeywordRule;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    /**
     * Ownership plan page: the user's plans, and the generator.
     */
    public function index(Request $request): View
    {
        $plans = Plan::where('user_id', $request->user()->id)
            ->with('expense', 'actions')
            ->latest()
            ->get();

        return view('plan', [
            'plans' => $plans,
            'expenses' => Expense::where('user_id', $request->user()->id)
                ->where('active', true)
                ->orderBy('created_at', 'desc')
                ->get(),
        ]);
    }

    /**
     * Generate a 12-month ownership plan for one expense, seeding the
     * checklist steps from the matching keyword rule.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_id' => ['required', 'integer'],
        ]);

        $expense = Expense::where('id', $validated['expense_id'])
            ->where('user_id', $request->user()->id)
            ->where('active', true)
            ->first();

        if (! $expense) {
            return redirect()->route('expenses')
                ->with('error', 'Pick an active expense first — add one on the Expenses page.');
        }

        $rule = KeywordRule::for($expense->keyword ?: $expense->expense_name);

        $plan = Plan::create([
            'user_id' => $request->user()->id,
            'expense_id' => $expense->id,
            'estimated_equity' => $expense->estimated_equity(),
            'ownership_score' => $expense->estimated_score(),
            'next_action' => $rule->next_action,
            'status' => 'active',
        ]);

        foreach (explode('|', $rule->default_actions) as $actionName) {
            $plan->actions()->create(['action_name' => $actionName]);
        }

        return redirect()->route('plan', $plan)
            ->with('status', 'Ownership plan created for '.$expense->expense_name.'.');
    }

    public function show(Request $request, Plan $plan): View
    {
        $this->authorizePlan($request, $plan);

        return view('plan', [
            'plans' => collect([$plan]),
            'expenses' => Expense::where('user_id', $request->user()->id)
                ->where('active', true)
                ->orderBy('created_at', 'desc')
                ->get(),
        ]);
    }

    public function toggleAction(Request $request, Plan $plan, int $actionId): RedirectResponse
    {
        $this->authorizePlan($request, $plan);

        if (! $request->user()->isPaid()) {
            return redirect()->route('billing')
                ->with('error', 'The checklist is part of the $29 Ownership Plan. Add it to mark steps done.');
        }

        $action = $plan->actions()->where('id', $actionId)->first();

        if (! $action) {
            return redirect()->route('plan', $plan)
                ->with('error', 'That checklist step no longer exists on this plan.');
        }

        $action->toggle();

        return redirect()->route('plan', $plan)
            ->with('status', $action->done ? 'Step done: '.$action->action_name.'.' : 'Step reopened: '.$action->action_name.'.');
    }

    protected function authorizePlan(Request $request, Plan $plan): void
    {
        if ($plan->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
