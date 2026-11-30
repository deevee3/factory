<?php

namespace App\Http\Controllers;

use App\Models\Recommendation;
use App\Models\Review;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class LogbookController extends Controller
{
    /**
     * Season logbook: trips for the selected season, filterable by month,
     * location, weather and gear issue. Free accounts see 5 trips; paying
     * accounts see the whole season.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = $user->profile;

        $filters = [
            'month' => $request->query('month', ''),
            'location' => $request->query('location', ''),
            'weather' => $request->query('weather', ''),
            'gear' => $request->query('gear', ''),
        ];

        $query = Trip::forUser($user)
            ->where('trip_date', '>=', $profile->seasonStart()->toDateString())
            ->where('trip_date', '<=', $profile->seasonEnd()->toDateString());

        if ($filters['month'] !== '') {
            $monthStart = Carbon::parse($filters['month'].'-01');
            $query = $query->where('trip_date', '>=', $monthStart->toDateString())
                ->where('trip_date', '<=', $monthStart->endOfMonth()->toDateString());
        }

        if ($filters['location'] !== '') {
            $query = $query->where('location', $filters['location']);
        }

        if ($filters['weather'] !== '') {
            $query = $query->where('weather', $filters['weather']);
        }

        if ($filters['gear'] !== '') {
            $query = $query->where('gear_issue_type', $filters['gear']);
        }

        $isPaid = $user->isPaid();
        $tripLimit = Trip::FREE_TRIP_LIMIT;
        $trips = $isPaid ? $query->get() : $query->take($tripLimit)->get();
        $savings = Recommendation::forUser($user)
            ->where('shown_on_dashboard', true)
            ->sum('estimated_savings');

        return view('logbook', [
            'trips' => $trips,
            'filters' => $filters,
            'profile' => $profile,
            'isPaid' => $isPaid,
            'tripLimit' => $tripLimit,
            'seasonTripCount' => Trip::forUser($user)
                ->where('trip_date', '>=', $profile->seasonStart()->toDateString())
                ->where('trip_date', '<=', $profile->seasonEnd()->toDateString())
                ->count(),
            'totalCatch' => collect($trips)->sum('catch_count'),
            'totalRevenue' => collect($trips)->sum(fn (Trip $trip): float => (float) $trip->catch_count * (float) $trip->market_price),
            'estimatedSavings' => (int) $savings,
            'weatherOptions' => Trip::WEATHERS,
            'gearOptions' => Trip::GEAR_ISSUES,
            'ownerNotes' => Review::where('user_id', $user->id)
                ->whereNotNull('owner_note')
                ->latest('reviewed_at')
                ->pluck('owner_note'),
        ]);
    }
}
