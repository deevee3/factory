<?php

namespace App\Http\Controllers;

use App\Models\CooldownAction;
use App\Models\DepositLimit;
use App\Models\Loss;
use App\Models\WeeklyReview;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WeeklyReviewController extends Controller
{
    /**
     * Aggregate the stored logs into the weekly review: total loss, the triggers
     * behind them, completed pauses, and deposit-limit compliance. The snapshot
     * is written to hangover_weekly_reviews so the history is readable later.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $weekStart = now()->startOfWeek();

        $losses = Loss::where('user_id', $user->id)
            ->where('loss_time', '>=', $weekStart)
            ->orderBy('loss_time', 'desc')
            ->get();

        $completedPauses = CooldownAction::where('user_id', $user->id)
            ->where('action_type', 'pause')
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', $weekStart)
            ->count();

        $overdueLimits = DepositLimit::where('user_id', $user->id)
            ->where('status', 'due')
            ->where('due_date', '<', now()->startOfDay())
            ->count();

        $review = WeeklyReview::updateOrCreate(
            ['user_id' => $user->id, 'week_start' => $weekStart->toDateString()],
            [
                'total_loss' => round((float) $losses->sum('loss_amount'), 2),
                'completed_pauses' => $completedPauses,
                'overdue_limits' => $overdueLimits,
            ]
        );

        $triggers = $losses->countBy('emotion');

        return view('weekly-review', [
            'review' => $review,
            'weekStart' => $weekStart,
            'losses' => $losses,
            'triggers' => $triggers,
            'reviews' => WeeklyReview::where('user_id', $user->id)
                ->orderBy('week_start', 'desc')
                ->get(),
            'openLimits' => DepositLimit::where('user_id', $user->id)
                ->where('status', 'due')
                ->orderBy('due_date')
                ->get(),
        ]);
    }
}
