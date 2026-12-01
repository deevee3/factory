<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Models\Venue;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: nearby places with live join counts, the user's own RSVPs,
     * and the venue billing status when the user hosts a venue.
     */
    public function index(): View
    {
        $user = request()->user();

        $places = Place::orderBy('distance_miles')->get();

        $rsvpsByPlace = $user->rsvps()->get()
            ->keyBy('place_id');

        return view('dashboard', [
            'places' => $places,
            'rsvpsByPlace' => $rsvpsByPlace,
            'venue' => $user->venues()->first(),
        ]);
    }
}
