<?php

namespace App\Http\Controllers;

use App\Models\FraudFlag;
use App\Models\SpendRequest;
use App\Models\Team;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: card status, budget, recent requests, recent fraud
     * flags, and the quick spend request form.
     */
    public function index(): View
    {
        $team = Team::forUser(Auth::user());

        return view('dashboard', [
            'team' => $team,
            'cards' => $team->cards()->orderBy('card_id')->get(),
            'requests' => $team->requests()->latest()->take(10)->get(),
            'flags' => FraudFlag::whereIn('request_id', $team->requests()->pluck('id')->all())
                ->latest()
                ->take(5)
                ->get(),
            'spentThisMonth' => (float) SpendRequest::forTeamThisMonth($team)->sum('approved_amount'),
        ]);
    }

}
