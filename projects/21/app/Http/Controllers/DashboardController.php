<?php

namespace App\Http\Controllers;

use App\Models\Artifact;
use App\Models\Membership;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Signed-in home: the account, this user's recent submissions and orders,
 * and what is currently on the marketplace.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        return view('dashboard', [
            'user' => $user,
            'membership' => Membership::where('user_id', $user->id)->orderByDesc('updated_at')->first(),
            'submissions' => $user->artifacts()->with('scores')->orderByDesc('created_at')->take(5)->get(),
            'orders' => $user->orders()->orderByDesc('created_at')->take(5)->get(),
            'featured' => Artifact::where('status', Artifact::STATUS_LISTED)
                ->orderByDesc('created_at')
                ->take(3)
                ->get(),
        ]);
    }
}
