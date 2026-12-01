<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Plan;
use App\Models\PlanStep;
use App\Models\Swap;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SwapPlanController extends Controller
{
    /**
     * Swap plan page: the user's swaps and the weekly plans built from them.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('plans/index', [
            'user' => $user,
            'swaps' => Swap::where('user_id', $user->id)->orderBy('created_at', 'desc')->get(),
            'plans' => Plan::where('user_id', $user->id)
                ->orderBy('week_start', 'desc')
                ->with('steps')
                ->get(),
            'planLimit' => User::FREE_PLAN_LIMIT,
        ]);
    }

    /**
     * "Try swap" on an item detail page: record the swap the user wants to
     * make. Building a week out of it happens on the plan page.
     */
    public function trySwap(Request $request, Item $item): RedirectResponse
    {
        $validated = $request->validate([
            'swap_text' => ['required', 'string', 'max:200'],
            'start_date' => ['nullable', 'date'],
        ]);

        $swap = Swap::create([
            'user_id' => $request->user()->id,
            'item_id' => $item->id,
            'swap_text' => $validated['swap_text'],
            'start_date' => $validated['start_date'] ?? now(),
            'status' => 'planned',
        ]);

        return redirect()->route('plans.index')
            ->with('status', 'Swap recorded: '.$item->name.' → '.$swap->swap_text.'. Build a week around it below.');
    }

    /**
     * Turn one flagged item into a weekly plan: a plan row plus a step for the
     * swap, due at the end of that week.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'swap_id' => ['required', 'integer'],
            'week_start' => ['required', 'date'],
            'reminder_day' => ['required', 'string', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
        ]);

        $user = $request->user();

        $swap = Swap::where('user_id', $user->id)->find($validated['swap_id']);

        if (! $swap) {
            return redirect()->route('plans.index')
                ->with('error', 'Pick one of your swaps first.');
        }

        if (! $user->canCreatePlan()) {
            return redirect()->route('billing')
                ->with('error', 'The free plan runs '.User::FREE_PLAN_LIMIT.' swap plan. Upgrade to the Pilot plan for weekly plans.');
        }

        $weekStart = Carbon::parse($validated['week_start']);

        $plan = Plan::create([
            'user_id' => $user->id,
            'week_start' => $weekStart,
            'reminder_day' => $validated['reminder_day'],
        ]);

        PlanStep::create([
            'plan_id' => $plan->id,
            'item_id' => $swap->item_id,
            'swap_text' => $swap->swap_text,
            'due_date' => $weekStart->copy()->addDays(6),
            'status' => 'todo',
        ]);

        $swap->update(['status' => 'active', 'start_date' => $weekStart]);

        return redirect()->route('plans.index')
            ->with('status', 'Weekly plan created for '.$swap->swap_text.'.');
    }

    /**
     * "Mark done" on a plan step. When every step of the plan is done, the
     * swap behind it is completed.
     */
    public function markDone(Request $request, PlanStep $step): RedirectResponse
    {
        if ($step->plan->user_id !== $request->user()->id) {
            return redirect()->route('plans.index')
                ->with('error', 'That step belongs to another account.');
        }

        $step->update(['status' => 'done', 'done_at' => now()]);

        $remaining = $step->plan->steps()->where('status', '!=', 'done')->count();

        if ($remaining === 0) {
            $swap = Swap::where('user_id', $request->user()->id)
                ->where('item_id', $step->item_id)
                ->first();

            if ($swap) {
                $swap->update(['status' => 'completed', 'completed_at' => now()]);
            }
        }

        return redirect()->route('plans.index')
            ->with('status', 'Step marked done: '.$step->swap_text.'.');
    }
}
