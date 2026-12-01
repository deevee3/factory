<?php

namespace App\Http\Controllers;

use App\Models\PlatformFee;
use App\Services\HangoverRules;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: the latest hangover log, its calculated cost, the risk
     * flag, the recommended cooldown action, and the quick log form.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $latestLoss = $user->latestLoss();

        return view('dashboard', [
            'user' => $user,
            'latestLoss' => $latestLoss,
            'cost' => $latestLoss ? $latestLoss->cost() : null,
            'breakdown' => $latestLoss ? HangoverRules::costBreakdown($latestLoss) : null,
            'riskFlag' => HangoverRules::recordRiskFlag($user),
            'recommendation' => $latestLoss ? $latestLoss->recommendation() : null,
            'logLimitReached' => ! $user->isPaid() && $user->losses()->count() >= HangoverRules::FREE_LOG_LIMIT,
            'platforms' => PlatformFee::orderBy('platform')->get(),
        ]);
    }
}
