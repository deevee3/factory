<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\Reminder;
use App\Models\Suggestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SuggestionController extends Controller
{
    /**
     * All generated suggestions, ordered by score, signal, status and date.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Suggestion::where('user_id', $user->id);

        if ($request->query('status') && $request->query('status') !== 'all') {
            $query->where('status', $request->query('status'));
        }

        if ($request->query('signal')) {
            $query->where('signal', $request->query('signal'));
        }

        $sort = match ($request->query('sort', 'score')) {
            'created' => 'created_at',
            'signal' => 'signal',
            'status' => 'status',
            default => 'score',
        };

        return view('suggestions/index', [
            'user' => $user,
            'suggestions' => $query->orderBy($sort, 'desc')->orderBy('created_at', 'desc')->get(),
            'status' => $request->query('status', 'all'),
            'signal' => $request->query('signal', ''),
            'sort' => $request->query('sort', 'score'),
            'open' => Suggestion::where('user_id', $user->id)->where('status', 'open')->count(),
            'accepted' => Suggestion::where('user_id', $user->id)->where('status', 'accepted')->count(),
            'ignored' => Suggestion::where('user_id', $user->id)->where('status', 'ignored')->count(),
        ]);
    }

    public function show(Suggestion $suggestion): View
    {
        $user = $this->owned($suggestion);

        return view('suggestions/show', [
            'user' => $user,
            'suggestion' => $suggestion,
            'actions' => $suggestion->actions()->orderBy('created_at', 'desc')->get(),
        ]);
    }

    /**
     * Accept: writes the suggestion status, the action log entry, and — for Pro
     * users — the reminder the scheduled jobs will surface.
     */
    public function accept(Suggestion $suggestion): RedirectResponse
    {
        $user = $this->owned($suggestion);

        $suggestion->update([
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        Action::record($user, 'accept', $suggestion->rule?->status_after_accept ?? 'done', [
            'suggestion' => $suggestion->title,
            'signal' => $suggestion->signal,
            'score' => $suggestion->score,
        ], $suggestion->id);

        if ($user->isPro()) {
            Reminder::forAcceptedSuggestion($suggestion);
        }

        return redirect()->route('dashboard')
            ->with('status', 'Accepted: '.$suggestion->title.' ('.($suggestion->rule?->status_after_accept ?? 'done').')');
    }

    /**
     * Edit saves a revised suggestion body.
     */
    public function update(Request $request, Suggestion $suggestion): RedirectResponse
    {
        $user = $this->owned($suggestion);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $suggestion->update(['title' => $validated['title'], 'body' => $validated['body'], 'status' => 'edited']);

        Action::record($user, 'edit', 'edited', ['suggestion' => $validated['title']], $suggestion->id);

        return redirect()->route('suggestions.show', $suggestion)
            ->with('status', 'Suggestion updated.');
    }

    public function ignore(Suggestion $suggestion): RedirectResponse
    {
        $user = $this->owned($suggestion);

        $suggestion->update(['status' => 'ignored']);

        Action::record($user, 'ignore', 'closed', ['suggestion' => $suggestion->title], $suggestion->id);

        return redirect()->route('dashboard')
            ->with('status', 'Ignored: '.$suggestion->title);
    }

    /**
     * Snooze sets a future review time.
     */
    public function snooze(Request $request, Suggestion $suggestion): RedirectResponse
    {
        $user = $this->owned($suggestion);

        $validated = $request->validate([
            'hours' => ['required', 'integer', 'min:1', 'max:168'],
        ]);

        $until = now()->addHours($validated['hours']);

        $suggestion->update(['status' => 'snoozed', 'snoozed_until' => $until]);

        Action::record($user, 'snooze', 'scheduled', [
            'suggestion' => $suggestion->title,
            'until' => $until->toIso8601String(),
        ], $suggestion->id);

        return redirect()->route('dashboard')
            ->with('status', 'Snoozed until '.$until->format('M j, H:i').'.');
    }

    private function owned(Suggestion $suggestion)
    {
        abort_if($suggestion->user_id !== Auth::id(), 404);

        return Auth::user();
    }
}
