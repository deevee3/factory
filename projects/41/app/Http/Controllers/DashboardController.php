<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: ownership score, active expenses, next action, plan status.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $expenses = Expense::where('user_id', $user->id)
            ->where('active', true)
            ->orderBy('created_at', 'desc')
            ->get();

        $plans = Plan::where('user_id', $user->id)
            ->with('expense', 'actions')
            ->latest()
            ->get();

        $currentPlan = $plans->first();

        return view('dashboard', [
            'user' => $user,
            'expenses' => $expenses,
            'plans' => $plans,
            'currentPlan' => $currentPlan,
            'latestReview' => $currentPlan ? $currentPlan->reviews()->latest('month_number')->first() : null,
            'ownershipScore' => $currentPlan ? $currentPlan->progressScore() : 0,
            'monthlyTotal' => $expenses->sum('monthly_cost'),
            'subscription' => $user->subscription('default'),
        ]);
    }
}
