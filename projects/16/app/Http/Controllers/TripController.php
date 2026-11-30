<?php

namespace App\Http\Controllers;

use App\Models\MarketPrice;
use App\Models\Trip;
use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();

        return view('trips/create', [
            'tripsUsed' => Trip::forUser($user)->count(),
            'tripLimit' => Trip::FREE_TRIP_LIMIT,
            'canLogMore' => $user->isPaid() || Trip::forUser($user)->count() < Trip::FREE_TRIP_LIMIT,
            'weatherOptions' => Trip::WEATHERS,
            'gearOptions' => Trip::GEAR_ISSUES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $this->validateTrip($request);

        if (! $user->isPaid() && Trip::forUser($user)->count() >= Trip::FREE_TRIP_LIMIT) {
            return redirect()->route('trips.create')->with(
                'error',
                'Free accounts log 5 trips. Upgrade to $5/mo (or $49 for the season) to log the whole season.'
            );
        }

        $trip = Trip::create($validated + ['user_id' => $user->id]);

        $this->attachTripDetails($trip, $validated);

        $result = (new RuleEngine())->runForTrip($trip);

        if (Trip::where('user_id', $user->id)
            ->where('trip_date', $trip->trip_date)
            ->where('location', $trip->location)
            ->count() > 1) {
            $result['warnings'][] = 'Another trip already exists for this date and location. Duplicates are allowed, but check the logbook.';
        }

        if ($result['warnings']) {
            $request->session()->flash('warnings', $result['warnings']);
        }

        return redirect()->route('trips.show', $trip)
            ->with('status', 'Trip logged. The rule engine ran on it.');
    }

    public function show(Request $request, Trip $trip): View
    {
        $this->authorizeTrip($request, $trip);

        return view('trips/show', [
            'trip' => $trip,
            'recommendations' => $trip->recommendations()->orderBy('id')->get(),
            'gearIssues' => $trip->gearIssues()->orderBy('created_at')->get(),
            'prices' => $trip->marketPrices()->orderBy('recorded_at')->get(),
            'gearOptions' => Trip::GEAR_ISSUES,
        ]);
    }

    public function edit(Request $request, Trip $trip): View
    {
        $this->authorizeTrip($request, $trip);

        return view('trips/edit', [
            'trip' => $trip,
            'weatherOptions' => Trip::WEATHERS,
            'gearOptions' => Trip::GEAR_ISSUES,
        ]);
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        $this->authorizeTrip($request, $trip);

        $validated = $this->validateTrip($request);

        $trip->update($validated);
        $this->attachTripDetails($trip, $validated);

        $result = (new RuleEngine())->runForTrip($trip);

        return redirect()->route('trips.show', $trip)
            ->with('status', 'Trip updated. The rule engine ran again.');
    }

    public function destroy(Request $request, Trip $trip): RedirectResponse
    {
        $this->authorizeTrip($request, $trip);

        $trip->delete();

        return redirect()->route('dashboard')->with('status', 'Trip deleted.');
    }

    /**
     * Record the outcome of a trip: what the fisherman actually did with the
     * recommendation.
     */
    public function markOutcome(Request $request, Trip $trip): RedirectResponse
    {
        $this->authorizeTrip($request, $trip);

        $validated = $request->validate([
            'outcome' => ['required', 'string', 'in:saved,wasted,partial,followed_recommendation'],
        ]);

        $trip->update($validated);

        return redirect()->route('trips.show', $trip)
            ->with('status', 'Outcome recorded on trip '.$trip->location.'.');
    }

    protected function validateTrip(Request $request): array
    {
        return $request->validate([
            'trip_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            // Weather is required: a trip without weather cannot be saved.
            'weather' => ['required', 'string', 'in:clear,rain_wind'],
            'catch_count' => ['required', 'integer', 'min:0', 'max:5000'],
            'gear_issue_type' => ['nullable', 'string', 'max:60'],
            'market_price' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'outcome' => ['nullable', 'string', 'max:60'],
        ]);
    }

    /**
     * A gear issue entered on the trip becomes a lobster_gear_issues row, and a
     * market price becomes a lobster_market_prices row that also updates the
     * trip (PRD Feature behavior).
     */
    protected function attachTripDetails(Trip $trip, array $validated): void
    {
        $gear = $validated['gear_issue_type'] ?? null;

        if ($gear) {
            $trip->gearIssues()->firstOrCreate(
                ['issue_type' => $gear, 'fixed_at' => null],
                ['severity' => 'medium', 'notes' => 'Logged with the trip.'],
            );
        }

        if (isset($validated['market_price']) && $validated['market_price'] !== null) {
            MarketPrice::create([
                'trip_id' => $trip->id,
                'price_per_lb' => $validated['market_price'],
                'source_note' => 'Entered on the trip form',
                'recorded_at' => now(),
            ]);
        }
    }

    protected function authorizeTrip(Request $request, Trip $trip): void
    {
        if ($trip->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403, 'That trip belongs to another fisherman.');
        }
    }
}
