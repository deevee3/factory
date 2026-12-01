<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Plan;
use App\Models\Rule;
use App\Models\Swap;
use App\Models\UserItem;
use App\Services\RuleEngine;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: today's concern, saved items, the next swap, and the
     * feeling trend — all read from the shared database.
     */
    public function index(): View
    {
        $user = Auth::user();

        $saved = UserItem::where('user_id', $user->id)
            ->orderBy('saved_at', 'desc')
            ->get();

        $latestLookup = $saved->first();

        $nextSwap = Swap::where('user_id', $user->id)
            ->where('status', '!=', 'completed')
            ->orderBy('created_at', 'desc')
            ->first();

        $logs = $user->feelingLogs()->orderBy('logged_at', 'desc')->get();

        $trend = $logs->avg(fn ($log) => $log->average());

        return view('dashboard', [
            'user' => $user,
            'rules' => Rule::ordered(),
            'savedItems' => $saved,
            'latestLookup' => $latestLookup,
            'nextSwap' => $nextSwap,
            'plans' => Plan::where('user_id', $user->id)->orderBy('week_start', 'desc')->get(),
            'logs' => $logs,
            'trend' => $trend === null ? null : round((float) $trend, 1),
            'sampleItem' => Item::where('source_type', 'sample')->orderBy('score', 'desc')->first(),
        ]);
    }
}
