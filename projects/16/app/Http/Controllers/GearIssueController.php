<?php

namespace App\Http\Controllers;

use App\Models\GearIssue;
use App\Models\Trip;
use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GearIssueController extends Controller
{
    /**
     * Every gear issue on the signed-in fisherman's trips, with the trips that
     * are still waiting for a fix.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $issues = GearIssue::whereHas('trip', fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('fixed_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('gear_issues', [
            'issues' => $issues,
            'trips' => Trip::forUser($user)->get(),
            'gearOptions' => Trip::GEAR_ISSUES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'trip_id' => ['required', 'integer'],
            'issue_type' => ['required', 'string', 'max:60'],
            'severity' => ['nullable', 'string', 'in:low,medium,high'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $trip = Trip::where('id', $validated['trip_id'])->where('user_id', $user->id)->first();

        if (! $trip) {
            return redirect()->route('gear_issues.index')->with('error', 'That trip is not yours.');
        }

        $issue = GearIssue::create([
            'trip_id' => $trip->id,
            'issue_type' => $validated['issue_type'],
            'severity' => $validated['severity'] ?? 'medium',
            'notes' => $validated['notes'] ?? null,
        ]);

        // A new gear issue changes future rule matching, so re-run the engine.
        (new RuleEngine())->runForTrip($trip);

        return redirect()->route('gear_issues.index')
            ->with('status', 'Gear issue logged: '.$issue->issue_type.'. Recommendations refreshed.');
    }

    public function fix(Request $request, GearIssue $issue): RedirectResponse
    {
        $trip = $issue->trip;

        if (! $trip || $trip->user_id !== $request->user()->id) {
            abort(403, 'That gear issue belongs to another fisherman.');
        }

        $issue->update(['fixed_at' => now()]);

        // Marking it fixed removes it from future gear-first recommendations.
        (new RuleEngine())->runForTrip($trip);

        return redirect()->route('gear_issues.index')
            ->with('status', 'Gear issue marked fixed. Recommendations refreshed.');
    }
}
