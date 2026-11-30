<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AskRequest;
use App\Models\CuratorNote;
use App\Models\Pick;
use App\Services\RecommendationMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CuratorController extends Controller
{
    /**
     * The queue: asks D'Vaughn has to answer, each with the deterministic
     * match the rules table produces as the starting suggestion.
     */
    public function queue(): View
    {
        $this->curator();

        $asks = AskRequest::where('status', '!=', 'draft')
            ->orderBy('status')
            ->orderBy('created_at')
            ->get();

        $matcher = new RecommendationMatcher();

        return view('curator/queue', [
            'asks' => $asks,
            'suggestions' => $asks->mapWithKeys(fn (AskRequest $ask) => [$ask->id => $matcher->match($ask)]),
        ]);
    }

    /**
     * Write or edit the pick and reason, and mark the request answered.
     */
    public function answer(Request $request, AskRequest $ask): RedirectResponse
    {
        $curator = $this->curator();

        $validated = $request->validate([
            'pick_name' => ['required', 'string', 'max:200'],
            'reason' => ['required', 'string', 'max:1000'],
            'source_recommendation_id' => ['nullable', 'integer'],
        ]);

        Pick::updateOrCreate(
            ['request_id' => $ask->id],
            [
                'pick_name' => $validated['pick_name'],
                'reason' => $validated['reason'],
                'source_recommendation_id' => $validated['source_recommendation_id'] ?: null,
                'curator_id' => $curator->id,
            ],
        );

        $ask->update([
            'status' => 'answered',
            'answered_at' => now(),
        ]);

        ActivityLog::record($ask->user_id, 'curator:answered', $ask->id);

        return redirect()->route('curator.queue')
            ->with('status', 'Pick saved for '.$ask->city.' '.$ask->occasion.'.');
    }

    /**
     * A note on a request before the final answer.
     */
    public function note(Request $request, AskRequest $ask): RedirectResponse
    {
        $curator = $this->curator();

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        CuratorNote::create([
            'request_id' => $ask->id,
            'curator_id' => $curator->id,
            'note' => $validated['note'],
        ]);

        ActivityLog::record(Auth::id(), 'curator:note', $ask->id);

        return redirect()->route('curator.queue')
            ->with('status', 'Note added to the request.');
    }
}
