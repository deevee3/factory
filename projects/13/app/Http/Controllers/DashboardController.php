<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\ExitPlan;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: audit status, score, top patterns, exit plan status,
     * artifact status, and review status, with a button for each page.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'audit' => Audit::latestForUser($user),
            'plan' => ExitPlan::latestForUser($user),
            'artifact' => $user->artifacts->first(),
            'review' => $user->reviews->first(),
        ]);
    }
}
