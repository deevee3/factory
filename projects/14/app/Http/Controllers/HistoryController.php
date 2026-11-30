<?php

namespace App\Http\Controllers;

use App\Models\AskRequest;
use App\Models\Recommendation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HistoryController extends Controller
{
    /**
     * Every ask for the signed-in user, filterable by status, city, occasion
     * and rating. Rows load from recommender_requests and recommender_ratings.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:120'],
            'occasion' => ['nullable', 'string', 'max:120'],
            'rating' => ['nullable', 'string', 'max:10'],
        ]);

        $query = AskRequest::where('user_id', Auth::id());

        if (($filters['status'] ?? '') !== '') {
            $query->where('status', $filters['status']);
        }

        if (($filters['city'] ?? '') !== '') {
            $query->where('city', $filters['city']);
        }

        if (($filters['occasion'] ?? '') !== '') {
            $query->where('occasion', $filters['occasion']);
        }

        if (($filters['rating'] ?? '') !== '') {
            $query->whereHas('ratings', function ($ratingQuery) use ($filters) {
                $ratingQuery->where('rating', $filters['rating']);
            });
        }

        return view('history', [
            'asks' => $query->orderBy('created_at', 'desc')->get(),
            'filters' => $filters,
            'cities' => Recommendation::distinctCities(),
            'occasions' => Recommendation::distinctOccasions(),
        ]);
    }
}
