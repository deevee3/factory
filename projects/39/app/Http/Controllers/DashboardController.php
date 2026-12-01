<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use App\Models\FocusSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: the current focus target, recent completed sessions, and
     * the pack status. "Start session" creates a row and opens the focus page.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $preferences = $user->preferences();

        return view('dashboard', [
            'user' => $user,
            'preferences' => $preferences,
            'openSession' => FocusSession::where('user_id', $user->id)
                ->where('completed', false)
                ->orderBy('started_at', 'desc')
                ->first(),
            'recentSessions' => FocusSession::where('user_id', $user->id)
                ->where('completed', true)
                ->orderBy('ended_at', 'desc')
                ->limit(5)
                ->get(),
            'sessionsCompleted' => FocusSession::where('user_id', $user->id)
                ->where('completed', true)
                ->count(),
            'contentTypes' => ContentType::list(),
        ]);
    }
}
