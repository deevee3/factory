<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\RuleEngine;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The couple's home: profile, today's check-in status, relationship
     * score, the latest suggested action, and the way into every other page.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        try {
            $couple = $user->couple;
            $today = Carbon::today()->toDateString();
            $windowStart = Carbon::today()->subDays(6);

            return view('dashboard', [
                'user' => $user,
                'couple' => $couple,
                'today' => $today,
                'checkIns' => $couple
                    ? $couple->checkIns()->whereDate('day', '>=', $windowStart)->get()
                    : collect(),
                'scores' => $couple ? RuleEngine::scores($couple, $windowStart, Carbon::today()) : null,
                'action' => $couple
                    ? $couple->actions()->where('status', 'pending')->orderBy('created_at', 'desc')->first()
                    : null,
                'openActions' => $couple ? $couple->actions()->where('status', 'pending')->count() : 0,
                'completedActions' => $couple ? $couple->actions()->where('status', 'completed')->count() : 0,
                'prompts' => ($couple && $user->isPilot()) ? RuleEngine::guidedPrompts($couple) : [],
                'subscription' => $user->subscription('default'),
                'databaseError' => false,
            ]);
        } catch (QueryException $e) {
            // The shared database is unreachable: the page still renders and
            // says what to do, instead of a blank 500.
            return view('dashboard', [
                'user' => $user,
                'couple' => null,
                'today' => Carbon::today()->toDateString(),
                'checkIns' => collect(),
                'scores' => null,
                'action' => null,
                'openActions' => 0,
                'completedActions' => 0,
                'prompts' => [],
                'subscription' => null,
                'databaseError' => true,
            ]);
        }
    }
}
