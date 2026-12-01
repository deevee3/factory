<?php

namespace App\Http\Controllers;

use App\Models\FeelingLog;
use App\Models\Swap;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackerController extends Controller
{
    /**
     * Feeling tracker: log energy, digestion, skin, and mood after a swap.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('tracker', [
            'user' => $user,
            'swaps' => Swap::where('user_id', $user->id)->orderBy('created_at', 'desc')->get(),
            'logs' => FeelingLog::where('user_id', $user->id)
                ->orderBy('logged_at', 'desc')
                ->get(),
            'logLimit' => User::FREE_LOG_LIMIT,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'swap_id' => ['required', 'integer'],
            'energy' => ['required', 'integer', 'min:1', 'max:5'],
            'digestion' => ['required', 'integer', 'min:1', 'max:5'],
            'skin' => ['required', 'integer', 'min:1', 'max:5'],
            'mood' => ['required', 'integer', 'min:1', 'max:5'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        $swap = Swap::where('user_id', $user->id)->find($validated['swap_id']);

        if (! $swap) {
            return redirect()->route('tracker.index')
                ->with('error', 'Choose a swap to log how you feel about.');
        }

        if (! $user->canLogFeelings()) {
            return redirect()->route('billing')
                ->with('error', 'The free plan logs '.User::FREE_LOG_LIMIT.' feeling entries. Upgrade to the Pilot plan for the full tracker history.');
        }

        $log = FeelingLog::create([
            'user_id' => $user->id,
            'swap_id' => $swap->id,
            'energy' => $validated['energy'],
            'digestion' => $validated['digestion'],
            'skin' => $validated['skin'],
            'mood' => $validated['mood'],
            'note' => $validated['note'] ?? null,
            'logged_at' => now(),
        ]);

        return redirect()->route('tracker.index')
            ->with('status', 'Logged how you feel: average '.$log->average().' out of 5.');
    }
}
