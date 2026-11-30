<?php

namespace App\Http\Controllers;

use App\Models\GearIssue;
use App\Models\Recommendation;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: today's top 3 recommendations, the last 5 trips, season
     * totals, open gear issues, and the estimated savings they add up to.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = $user->profile;

        $recommendations = Recommendation::topForUser($user);

        return view('dashboard', [
            'user' => $user,
            'profile' => $profile,
            'recommendations' => $recommendations,
            'trips' => Trip::forUser($user)->take(5)->get(),
            'tripCount' => Trip::forUser($user)->count(),
            'tripLimit' => Trip::FREE_TRIP_LIMIT,
            'openGearIssues' => GearIssue::whereHas('trip', fn ($query) => $query->where('user_id', $user->id))
                ->whereNull('fixed_at')
                ->latest('created_at')
                ->get(),
            'totalCatch' => Trip::forUser($user)->sum('catch_count'),
            'estimatedSavings' => (int) Recommendation::forUser($user)->sum('estimated_savings'),
            'subscription' => $user->subscription('default'),
        ]);
    }
}
