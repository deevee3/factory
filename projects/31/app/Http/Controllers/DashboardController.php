<?php

namespace App\Http\Controllers;

use App\Models\AdCreative;
use App\Models\BriefPack;
use App\Models\PilotSignup;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard/home (PRD): plan, weekly target, recent brief packs, quick
     * actions — every number is read back from the app's own tables.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('dashboard', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'limits' => $user->limits(),
            'packs' => BriefPack::where('user_id', $user->id)->orderBy('created_at', 'desc')->take(5)->get(),
            'creativeCount' => AdCreative::where('user_id', $user->id)->count(),
            'pilot' => PilotSignup::where('user_id', $user->id)->first(),
        ]);
    }
}
