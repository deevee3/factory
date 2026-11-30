<?php

namespace App\Http\Controllers;

use App\Models\Anchor;
use App\Models\Client;
use App\Models\CompletionEvent;
use App\Models\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Anchor workspace and anchor history (PRD pages "Anchor workspace" and
 * "Anchor history"). Saving an anchor applies the stored rule table to
 * generate the next action, and completion is recorded as an event.
 */
class AnchorController extends Controller
{
    public function workspace(Request $request, Client $client): View|RedirectResponse
    {
        if (! $client->canAccess($request->user())) {
            return redirect()->route('dashboard')->with('error', 'This client belongs to another organization.');
        }

        return view('anchors.workspace', [
            'client' => $client,
            'anchor' => $client->activeAnchor(),
            'action' => $client->activeAnchor()?->nextAction(),
            'rules' => Rule::keywordRules(),
        ]);
    }

    /**
     * Save the anchor and generate its next action from the rule table. The
     * keyword match is case-insensitive: exact keyword first, then the default
     * rule. The previous active anchor is archived, so history is kept.
     */
    public function store(Request $request, Client $client): RedirectResponse
    {
        if (! $client->canAccess($request->user())) {
            return redirect()->route('dashboard')->with('error', 'This client belongs to another organization.');
        }

        $validated = $request->validate([
            'anchor_text' => ['required', 'string', 'max:200'],
            'anchor_keyword' => ['nullable', 'string', 'max:40'],
        ]);

        $anchor = Anchor::record(
            $client,
            $validated['anchor_text'],
            $validated['anchor_keyword'] ?? null,
        );

        return redirect()->route('clients.show', $client)
            ->with('status', 'Anchor saved. Next action: '.$anchor->nextAction()->action_text);
    }

    /**
     * Mark the anchor done: a completion event, not a boolean on the anchor.
     */
    public function complete(Request $request, Anchor $anchor): RedirectResponse
    {
        $client = $anchor->client;

        if (! $client->canAccess($request->user())) {
            return redirect()->route('dashboard')->with('error', 'This anchor belongs to another organization.');
        }

        CompletionEvent::create([
            'anchor_id' => $anchor->id,
            'completed_at' => now(),
            'completed_by_user_id' => $request->user()->id,
            'note' => $request->input('note'),
        ]);

        return redirect()->route('clients.show', $client)
            ->with('status', 'Completion recorded for “'.$anchor->anchor_text.'”.');
    }

    public function history(Request $request, Client $client): View|RedirectResponse
    {
        if (! $client->canAccess($request->user())) {
            return redirect()->route('dashboard')->with('error', 'This client belongs to another organization.');
        }

        return view('anchors.history', [
            'client' => $client,
            'anchors' => $client->anchorHistory()->get(),
        ]);
    }
}
