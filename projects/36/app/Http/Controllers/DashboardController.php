<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Checklist;
use App\Models\MonthlyReminder;
use App\Models\PlanAccess;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: assessment status, selected path, checklist progress,
     * billing status, and the buttons the PRD requires.
     */
    public function index(): View
    {
        $user = Auth::user();
        $assessment = Assessment::forUser($user->id);
        $checklist = $assessment?->checklist;
        $review = Review::where('user_id', $user->id)->latest('id')->first();
        $reminder = PlanAccess::hasMonthly($user->id)
            ? MonthlyReminder::ensure($user->id, now()->format('Y-m'))
            : null;

        return view('dashboard', [
            'user' => $user,
            'assessment' => $assessment,
            'checklist' => $checklist,
            'progress' => $checklist?->progress(),
            'review' => $review,
            'reminder' => $reminder,
            'hasFullPlan' => PlanAccess::hasFullPlan($user->id),
            'hasMonthly' => PlanAccess::hasMonthly($user->id),
        ]);
    }
}
