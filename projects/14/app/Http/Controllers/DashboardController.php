<?php

namespace App\Http\Controllers;

use App\Models\AskRequest;
use App\Models\PlanSubscription;
use App\Models\Recommendation;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: saved taste profile, recent asks and their status,
     * billing status. Free users get the sample picks and an unlock call.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('dashboard', [
            'user' => $user,
            'profile' => $user->profile(),
            'asks' => AskRequest::where('user_id', $user->id)->orderBy('created_at', 'desc')->limit(8)->get(),
            'subscription' => PlanSubscription::forUser($user),
            'canAsk' => $user->canAsk(),
            'tags' => Tag::orderBy('id')->get(),
            'samples' => $user->canAsk() ? [] : Recommendation::samples(6),
        ]);
    }
}
