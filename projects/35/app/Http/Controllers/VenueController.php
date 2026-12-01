<?php

namespace App\Http\Controllers;

use App\Models\FeaturedListing;
use App\Models\Place;
use App\Models\VenueRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VenueController extends Controller
{
    /**
     * Venue dashboard: the place this host manages, RSVP counts, subscription
     * status, and the weekly "what's on" line.
     */
    public function dashboard(): View|RedirectResponse
    {
        $venue = request()->user()->venues()->first();

        if (! $venue) {
            return redirect()->route('venue.claim')
                ->with('error', 'You do not manage a place yet. Claim one to run a venue dashboard.');
        }

        return view('venue.dashboard', [
            'venue' => $venue,
            'places' => Place::where('id', $venue->place_id)->get(),
            'subscription' => $venue->currentSubscription(),
        ]);
    }

    /**
     * Venue listing editor form.
     */
    public function edit(Place $place): View|RedirectResponse
    {
        if (! $this->manages($place)) {
            return redirect()->route('venue.dashboard')
                ->with('error', 'That place is not yours to edit.');
        }

        return view('venue.editor', [
            'place' => $place,
            'subscription' => $place->venues()->first()?->currentSubscription(),
        ]);
    }

    /**
     * Save venue-managed place fields; the featured toggle writes to
     * tpf_featured_listings only while the subscription is active.
     */
    public function update(Request $request, Place $place): View|RedirectResponse
    {
        if (! $this->manages($place)) {
            return redirect()->route('venue.dashboard')
                ->with('error', 'That place is not yours to edit.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:80'],
            'type' => ['required', 'string', 'in:'.implode(',', config('thirdplace.place_types'))],
            'cost' => ['required', 'string', 'regex:'.config('thirdplace.cost_pattern')],
            'time' => ['required', 'string', 'regex:'.config('thirdplace.time_pattern')],
            'distance_miles' => ['required', 'numeric', 'between:0,10'],
            'recurring' => ['required', 'string', 'in:'.implode(',', config('thirdplace.recurring_values'))],
            'neighborhood' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'featured' => ['nullable', 'boolean'],
            'weekly_line' => ['nullable', 'string', 'max:200'],
        ]);

        $venue = $place->venues()->first();
        $subscription = $venue?->currentSubscription();

        $wantsFeatured = (bool) ($validated['featured'] ?? false);
        $canFeature = $subscription !== null && $subscription->countsAsPaid();

        $place->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'cost' => $validated['cost'],
            'time' => $validated['time'],
            'distance_miles' => (float) $validated['distance_miles'],
            'recurring' => $validated['recurring'],
            'neighborhood' => $validated['neighborhood'] ?? config('thirdplace.neighborhood'),
            'description' => $validated['description'] ?? null,
            'featured' => $wantsFeatured && $canFeature,
            'weekly_line' => $wantsFeatured && $canFeature ? ($validated['weekly_line'] ?? null) : null,
        ]);

        if ($venue) {
            FeaturedListing::updateOrCreate(
                ['place_id' => $place->id, 'venue_id' => $venue->id],
                [
                    'subscription_id' => $subscription?->id,
                    'weekly_line' => $validated['weekly_line'] ?? null,
                    'status' => ($wantsFeatured && $canFeature) ? 'active' : 'inactive',
                ]
            );
        }

        if ($wantsFeatured && ! $canFeature) {
            return redirect()->route('venue.editor', $place)
                ->with('error', 'Featured needs an active subscription. Subscribe on the billing page first.');
        }

        return redirect()->route('venue.dashboard')
            ->with('status', 'Listing saved for '.$place->name.'.');
    }

    /**
     * Venue claim form.
     */
    public function claim(): View
    {
        return view('venue.claim', [
            'places' => Place::orderBy('name')->get(),
            'requests' => VenueRequest::latest()->get(),
        ]);
    }

    public function storeClaim(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'venue_name' => ['required', 'string', 'min:3', 'max:80'],
            'email' => ['required', 'email', 'max:255'],
            'place_id' => ['nullable', 'integer', 'exists:tpf_places,id'],
        ]);

        $claim = VenueRequest::create([
            'venue_name' => $validated['venue_name'],
            'email' => $validated['email'],
            'place_id' => $validated['place_id'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('venue.claim')
            ->with('status', 'Claim submitted for '.$claim->venue_name.'. '
                .'A factory admin approves claims; yours is pending.');
    }

    /**
     * PRD venue access rule: only a user whose WorkOS email matches a venue's
     * host email may edit that venue's listing.
     */
    protected function manages(Place $place): bool
    {
        return $place->venues()->where('email', request()->user()->email)->exists();
    }
}
