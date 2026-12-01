<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Models\PlaceRule;
use App\Models\Rsvp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PlaceController extends Controller
{
    /**
     * Landing page: public listings, filter chips, featured badge, weekly line.
     * The Join button is disabled for visitors (PRD: join button rule).
     */
    public function landing(): View
    {
        return view('welcome', [
            'places' => Place::orderBy('distance_miles')->get(),
            'rules' => PlaceRule::orderBy('id')->get(),
            'selected' => null,
        ]);
    }

    /**
     * Filter results page: ?filter=<keyword> applies one tpf_place_rules row.
     */
    public function index(Request $request): View
    {
        $keyword = (string) $request->query('filter', '');
        $rule = $keyword === '' ? null : PlaceRule::where('keyword', $keyword)->first();

        $places = $rule ? Place::filteredBy($rule)->orderBy('distance_miles')->get()
            : Place::orderBy('distance_miles')->get();

        return view('places.index', [
            'places' => $places,
            'rules' => PlaceRule::orderBy('id')->get(),
            'selected' => $rule,
        ]);
    }

    public function show(Place $place): View
    {
        $rsvp = Auth::check()
            ? Rsvp::where('place_id', $place->id)->where('user_id', Auth::user()->id)->first()
            : null;

        return view('places.show', [
            'place' => $place,
            'rsvp' => $rsvp,
        ]);
    }

    /**
     * Join/RSVP: creates or updates the user's RSVP row (PRD: join button rule).
     */
    public function rsvp(Request $request, Place $place): RedirectResponse
    {
        $validated = $request->validate([
            'bring_friend' => ['nullable', 'boolean'],
        ]);

        $rsvp = Rsvp::updateOrCreate(
            ['place_id' => $place->id, 'user_id' => $request->user()->id],
            [
                'status' => 'joined',
                'bring_friend' => (bool) ($validated['bring_friend'] ?? false),
            ]
        );

        return redirect()->route('places.show', $place)
            ->with('status', 'You are on the list for '.$place->name.'. '.
                ($rsvp->bring_friend ? 'You are bringing a friend.' : ''));
    }

    /**
     * Cancel an RSVP: status becomes 'cancelled' (PRD: RSVP confirmation page).
     */
    public function cancelRsvp(Place $place): RedirectResponse
    {
        $rsvp = Rsvp::where('place_id', $place->id)->where('user_id', request()->user()->id)->first();

        if ($rsvp) {
            $rsvp->update(['status' => 'cancelled']);
        }

        return redirect()->route('places.show', $place)
            ->with('status', 'RSVP cancelled for '.$place->name.'.');
    }

    /**
     * Bring-a-friend toggle: saves bring_friend on the RSVP row.
     */
    public function bringFriend(Request $request, Place $place): RedirectResponse
    {
        $validated = $request->validate([
            'bring_friend' => ['required', 'boolean'],
        ]);

        $rsvp = Rsvp::updateOrCreate(
            ['place_id' => $place->id, 'user_id' => $request->user()->id],
            [
                'status' => 'joined',
                'bring_friend' => (bool) $validated['bring_friend'],
            ]
        );

        return redirect()->route('places.show', $place)
            ->with('status', $rsvp->bring_friend
                ? 'You are bringing a friend to '.$place->name.'.'
                : 'Bring-a-friend flag cleared.');
    }
}
