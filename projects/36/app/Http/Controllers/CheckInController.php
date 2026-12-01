<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\MonthlyCheckin;
use App\Models\MonthlyReminder;
use App\Models\PlanAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();
        $month = now()->format('Y-m');

        return view('checkins', [
            'monthly' => PlanAccess::hasMonthly($userId),
            'checkins' => MonthlyCheckin::where('user_id', $userId)->latest('month')->get(),
            'reminder' => PlanAccess::hasMonthly($userId) ? MonthlyReminder::ensure($userId, $month) : null,
            'month' => $month,
        ]);
    }

    /**
     * Submit this month's check-in: progress summary and next action.
     */
    public function store(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        if (! PlanAccess::hasMonthly($userId)) {
            return redirect()->route('billing')
                ->with('error', 'Monthly check-ins are for the $29/mo plan. Your monthly plan is not active.');
        }

        $validated = $request->validate([
            'month' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'progress_summary' => ['required', 'string', 'min:10', 'max:2000'],
            'next_action' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        MonthlyCheckin::updateOrCreate(
            ['user_id' => $userId, 'month' => $validated['month']],
            [
                'assessment_id' => Assessment::forUser($userId)?->id,
                'progress_summary' => $validated['progress_summary'],
                'next_action' => $validated['next_action'],
                'submitted_at' => now(),
            ]
        );

        MonthlyReminder::ensure($userId, $validated['month'])->update(['status' => 'done']);

        return redirect()->route('checkins')
            ->with('status', 'Check-in saved for '.$validated['month'].'.');
    }
}
