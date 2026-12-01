<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use App\Models\FocusSession;
use App\Models\ReflectionRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    /**
     * Start a session: create the row, then open the focus page.
     *
     * PRD rule — the target is the duration the user entered; if it is blank,
     * the seeded default duration for the selected content type is used.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'content_type_id' => ['nullable', 'integer'],
            'new_content_type' => ['nullable', 'string', 'max:60'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
        ]);

        $user = $request->user();

        $newName = trim((string) $request->input('new_content_type'));

        if ($newName !== '') {
            $contentType = ContentType::firstOrCreate(
                ['name' => $newName],
                [
                    'default_duration_minutes' => $validated['duration_minutes'] ?? 25,
                    'is_sample' => false,
                ],
            );
        } elseif ($validated['content_type_id']) {
            $contentType = ContentType::find($validated['content_type_id']);

            if (! $contentType) {
                return redirect()->route('dashboard')
                    ->with('error', 'That content type no longer exists. Choose one and try again.');
            }
        } else {
            $contentType = null;
        }

        $minutes = $validated['duration_minutes'] ?? $contentType?->default_duration_minutes;

        if (! $minutes) {
            return redirect()->route('dashboard')
                ->with('error', 'Pick a content type or enter a session length — a session needs a target.');
        }

        $session = FocusSession::create([
            'user_id' => $user->id,
            'content_type_id' => $contentType?->id,
            'duration_seconds' => (int) $minutes * 60,
            'started_at' => now(),
            'elapsed_seconds' => 0,
            'distraction_count' => 0,
            'completed' => false,
        ]);

        return redirect()->route('sessions.show', $session)
            ->with('status', 'Session started. Notice, log, continue.');
    }

    /**
     * The focus session page: timer, progress bar, distraction buttons, end.
     */
    public function show(Request $request, FocusSession $session): View
    {
        $this->authorizeSession($request, $session);

        return view('sessions/show', [
            'session' => $session,
            'preferences' => $request->user()->preferences(),
            'sessionsCompleted' => FocusSession::where('user_id', $session->user_id)
                ->where('completed', true)
                ->count(),
        ]);
    }

    /**
     * Each tap of a distraction button increments distraction_count by 1.
     */
    public function logDistraction(Request $request, FocusSession $session): RedirectResponse
    {
        $this->authorizeSession($request, $session);

        if ($session->completed) {
            return redirect()->route('sessions.show', $session)
                ->with('error', 'This session is already saved — start a new one to log distractions.');
        }

        $session->update([
            'distraction_count' => $session->distraction_count + 1,
            'elapsed_seconds' => $session->elapsedSeconds(),
        ]);

        return redirect()->route('sessions.show', $session)
            ->with('status', 'Logged. Distractions so far: '.$session->fresh()->distraction_count);
    }

    /**
     * End the session: save elapsed time, completion, and the reflection from
     * the rule table.
     */
    public function end(Request $request, FocusSession $session): RedirectResponse
    {
        $this->authorizeSession($request, $session);

        if ($session->completed) {
            return redirect()->route('sessions.show', $session)
                ->with('error', 'This session is already saved.');
        }

        $session->update([
            'ended_at' => now(),
            'elapsed_seconds' => $session->elapsedSeconds(),
            'completed' => true,
            'reflection' => ReflectionRule::messageFor((int) $session->distraction_count),
        ]);

        return redirect()->route('sessions.show', $session)
            ->with('status', 'Session saved. '.ReflectionRule::messageFor((int) $session->distraction_count));
    }

    /**
     * A session belongs to the signed-in user; anyone else gets a 404.
     */
    protected function authorizeSession(Request $request, FocusSession $session): void
    {
        if ($session->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
