<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\Incident;
use App\Models\IncidentResponse;
use App\Services\RuleMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function __construct(protected RuleMatcher $rules)
    {
    }

    /**
     * Incident report form for a deliverable: "this went wrong".
     */
    public function create(Deliverable $deliverable)
    {
        if (! $deliverable->canBeViewedBy(Auth::user())) {
            return response()->view('errors.forbidden', ['message' => 'That deliverable belongs to someone else.'], 403);
        }

        return view('incidents/create', [
            'deliverable' => $deliverable,
            'incidentBehavior' => $this->rules->incidentBehavior($deliverable->risk_level),
        ]);
    }

    /**
     * Save the incident. It is recorded in the database regardless of whether
     * the deliverable was paid for — the incident form always opens and saves.
     */
    public function store(Request $request, Deliverable $deliverable)
    {
        if (! $deliverable->canBeViewedBy(Auth::user())) {
            return response()->view('errors.forbidden', ['message' => 'That deliverable belongs to someone else.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'description' => ['required', 'string', 'max:5000'],
            'severity' => ['required', 'string', 'in:low,medium,high'],
            'requested_fix' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('incidents.create', $deliverable)
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $incident = Incident::create([
            'deliverable_id' => $deliverable->id,
            'user_id' => Auth::id(),
            'reviewer_id' => $deliverable->assigned_reviewer_id,
            'description' => $validated['description'],
            'severity' => $validated['severity'],
            'status' => 'open',
            'requested_fix' => $validated['requested_fix'] ?? null,
        ]);

        $deliverable->recordEvent('incident_opened', Auth::id(), $validated['severity'].' incident: '.$validated['description']);

        $whoAnswers = $deliverable->assigned_reviewer_id
            ? 'The assigned reviewer will respond.'
            : 'No reviewer is assigned yet — pay for a review to get a named human on this.';

        return redirect()->route('incidents.show', $incident)
            ->with('status', 'Incident recorded. '.$whoAnswers);
    }

    /**
     * Incident detail with its response history.
     */
    public function show(Incident $incident)
    {
        $user = Auth::user();
        $deliverable = $incident->deliverable;

        if (! $deliverable || ! $deliverable->canBeViewedBy($user)) {
            return response()->view('errors.forbidden', ['message' => 'That incident belongs to a deliverable you do not have access to.'], 403);
        }

        return view('incidents/show', [
            'incident' => $incident,
            'deliverable' => $deliverable,
        ]);
    }

    /**
     * A reviewer responds to an incident and moves its status.
     */
    public function respond(Request $request, Incident $incident): RedirectResponse
    {
        $user = Auth::user();
        $reviewer = $user->reviewer;

        if (! $reviewer || ! $reviewer->active) {
            return redirect()->route('incidents.show', $incident)
                ->with('error', 'Only an active reviewer can respond to an incident.');
        }

        $validated = $request->validate([
            'response' => ['required', 'string', 'max:5000'],
            'status' => ['required', 'string', 'in:open,resolved,closed'],
        ]);

        IncidentResponse::create([
            'incident_id' => $incident->id,
            'reviewer_id' => $reviewer->id,
            'response' => $validated['response'],
        ]);

        $incident->update([
            'reviewer_id' => $reviewer->id,
            'reviewer_response' => $validated['response'],
            'status' => $validated['status'],
            'resolved_at' => $validated['status'] === 'resolved' ? now() : $incident->resolved_at,
        ]);

        $incident->deliverable->recordEvent('incident_responded', Auth::id(), $reviewer->name.': '.$validated['response']);

        return redirect()->route('incidents.show', $incident)
            ->with('status', $reviewer->name.' responded and set the incident to '.$validated['status'].'.');
    }
}
