<?php

namespace App\Http\Controllers;

use App\Models\AskRequest;
use App\Models\ActivityLog;
use App\Models\Recommendation;
use App\Services\RecommendationMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AskController extends Controller
{
    /**
     * The Ask page. The option lists come straight from the curator's
     * recommendation table, so the form always matches the rows the curator
     * actually maintains.
     */
    public function create(): View
    {
        $user = Auth::user();

        return view('asks.create', [
            'user' => $user,
            'canAsk' => $user->canAsk(),
            'options' => $this->options(),
            'profile' => $user->profile(),
        ]);
    }

    /**
     * Submit an ask. With paid access the request goes to the curator queue;
     * without it, the PRD's rule applies: the ask is kept as a draft and the
     * user is sent to Billing to retry.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'city' => ['required', 'string', 'max:120'],
            'occasion' => ['required', 'string', 'max:120'],
            'budget_band' => ['required', 'string', 'max:60'],
            'vibe' => ['required', 'string', 'max:60'],
            'dietary_need' => ['required', 'string', 'max:60'],
            'time_available' => ['required', 'string', 'max:60'],
        ]);

        $user = Auth::user();
        $canAsk = $user->canAsk();

        $ask = AskRequest::create($validated + [
            'user_id' => $user->id,
            'status' => $canAsk ? 'pending' : 'draft',
        ]);

        if (! $canAsk) {
            ActivityLog::record($user->id, 'ask:draft', $ask->id);

            return redirect()->route('billing')->with(
                'error',
                'Your ask was saved as a draft. Submitting an ask needs a $5 pick credit or an active unlimited plan — unlock asks at Billing, then submit again.'
            );
        }

        $user->consumeAskCredit();
        ActivityLog::record($user->id, 'ask:submitted', $ask->id);

        return redirect()->route('asks.show', $ask)
            ->with('status', 'Ask submitted. D\'Vaughn answers within 24 hours.');
    }

    /**
     * One request: submitted fields, curator status and notes, the pick if
     * it has been answered, and the rating/notes form.
     */
    public function show(AskRequest $ask): View
    {
        $this->authorizeAsk($ask);

        return view('asks.show', [
            'ask' => $ask,
            'suggestion' => (new RecommendationMatcher())->match($ask),
        ]);
    }

    /**
     * The curator's final answer for a request.
     */
    public function recommendation(AskRequest $ask): View
    {
        $this->authorizeAsk($ask);

        return view('asks.recommendation', [
            'ask' => $ask,
            'pick' => $ask->pick,
            'suggestion' => (new RecommendationMatcher())->match($ask),
        ]);
    }

    /**
     * Save a yes/no rating plus the user's notes. Ratings are stored, never
     * used to learn preferences (PRD rule).
     */
    public function rate(Request $request, AskRequest $ask): RedirectResponse
    {
        $this->authorizeAsk($ask);

        $validated = $request->validate([
            'rating' => ['required', 'in:yes,no'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $ask->ratings()->create([
            'user_id' => Auth::id(),
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        if (! $ask->isDraft()) {
            $ask->update(['status' => 'rated']);
        }

        ActivityLog::record(Auth::id(), 'ask:rated', $ask->id);

        return redirect()->route('asks.show', $ask)
            ->with('status', 'Rating saved: '.$validated['rating']);
    }

    private function authorizeAsk(AskRequest $ask): void
    {
        $user = Auth::user();

        if ($ask->user_id !== $user->id && ! $user->isCurator()) {
            abort(403, 'That ask belongs to another account.');
        }
    }

    private function options(): array
    {
        $rows = Recommendation::all();

        return [
            'cities' => $rows->pluck('city')->unique()->sort()->values(),
            'occasions' => $rows->pluck('occasion')->unique()->sort()->values(),
            'budget_bands' => $rows->pluck('budget_band')->unique()->sort()->values(),
            'vibes' => $rows->pluck('vibe')->unique()->sort()->values(),
            'dietary_needs' => $rows->pluck('dietary_need')->unique()->sort()->values(),
            'times' => ['Under 1 hour', '1–2 hours', 'Flexible'],
        ];
    }
}
