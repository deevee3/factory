<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\FeaturedListing;
use App\Models\GoalKeyword;
use App\Models\UserAction;
use App\Services\ActionSelector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $neighborhood = $request->query('neighborhood') ?? $user->default_neighborhood;
        $goal = $request->query('goal') ?? $user->default_goal;

        return view('dashboard', [
            'user' => $user,
            'neighborhood' => $neighborhood,
            'goal' => $goal,
            'neighborhoods' => Action::distinct()->pluck('neighborhood')->sort(),
            'goals' => GoalKeyword::orderBy('keyword')->pluck('keyword'),
            'next' => (new ActionSelector)->next($user, $neighborhood, $goal),
            'featured' => FeaturedListing::activeNow()->get(),
            'journal' => UserAction::where('user_id', $user->id)
                ->where('status', 'completed')
                ->orderBy('completed_at', 'desc')
                ->take(5)
                ->get(),
            'subscription' => $user->subscription('default'),
        ]);
    }

    /**
     * The same next-action rule, for the dashboard's selector refresh
     * (no page reload).
     */
    public function nextAction(Request $request): JsonResponse
    {
        $user = Auth::user();

        $next = (new ActionSelector)->next(
            $user,
            $request->query('neighborhood') ?? $user->default_neighborhood,
            $request->query('goal') ?? $user->default_goal,
        );

        return response()->json($next);
    }

    /**
     * Mark the shown action done: create the completed user_action row with
     * the proof (note, photo, or timestamp) straight from the dashboard form.
     */
    public function complete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source' => ['required', 'in:action,featured'],
            'id' => ['required', 'integer'],
            'proof_note' => ['nullable', 'string', 'max:1000'],
            'proof_photo' => ['nullable', 'file', 'image', 'max:4096'],
        ]);

        $target = $validated['source'] === 'featured'
            ? FeaturedListing::activeNow()->find($validated['id'])
            : Action::find($validated['id']);

        if (! $target) {
            return redirect()->route('dashboard')
                ->with('error', 'That action is no longer available.');
        }

        $userAction = UserAction::create([
            'user_id' => $request->user()->id,
            'action_id' => $validated['source'] === 'action' ? $target->id : null,
            'featured_listing_id' => $validated['source'] === 'featured' ? $target->id : null,
            'status' => 'completed',
            'completed_at' => now(),
            'proof_type' => $target->proof_type,
            'proof_note' => ($validated['proof_note'] ?? '') !== '' ? $validated['proof_note'] : null,
            'proof_photo_path' => $request->hasFile('proof_photo') ? $request->file('proof_photo')->store('proofs') : null,
            'timestamp' => now(),
        ]);

        return redirect()->route('dashboard')
            ->with('status', 'Done. Proof saved — here is the next one.');
    }
}
