<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgressController extends Controller
{
    /**
     * Progress review page for one plan: monthly reviews, the action status,
     * and the dashboard score that the reviews snapshot.
     */
    public function index(Request $request, Plan $plan): View
    {
        $this->authorizePlan($request, $plan);

        return view('progress', [
            'plan' => $plan,
            'reviews' => $plan->reviews()->latest('month_number')->get(),
        ]);
    }

    /**
     * Record a monthly review. The monthly review template is a paid feature
     * (PRD: paying users unlock the checklist and monthly progress review).
     */
    public function store(Request $request, Plan $plan): RedirectResponse
    {
        $this->authorizePlan($request, $plan);

        if (! $request->user()->isPaid()) {
            return redirect()->route('billing')
                ->with('error', 'Monthly progress reviews are part of the $29 Ownership Plan.');
        }

        $validated = $request->validate([
            'month_number' => ['required', 'integer', 'min:1', 'max:12'],
            'notes' => ['required', 'string', 'max:2000'],
        ]);

        $plan->reviews()->create([
            'month_number' => $validated['month_number'],
            'notes' => $validated['notes'],
            'score_snapshot' => $plan->progressScore(),
        ]);

        return redirect()->route('progress', $plan)
            ->with('status', 'Review recorded for month '.$validated['month_number'].'.');
    }

    protected function authorizePlan(Request $request, Plan $plan): void
    {
        if ($plan->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
