<?php

namespace App\Http\Controllers;

use App\Models\Recommendation;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecommendationController extends Controller
{
    /**
     * Season recommendations, filterable by weather, gear issue, catch,
     * market price and risk. Each row links to its trip and names the rule
     * that fired.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = [
            'weather' => $request->query('weather', ''),
            'gear' => $request->query('gear', ''),
            'min_catch' => $request->query('min_catch', ''),
            'min_price' => $request->query('min_price', ''),
            'risk' => $request->query('risk', ''),
        ];

        $query = Recommendation::forUser($user);

        if ($filters['weather'] !== '') {
            $query = $query->whereHas('trip', fn ($t) => $t->where('weather', $filters['weather']));
        }

        if ($filters['gear'] !== '') {
            $query = $query->whereHas('trip', fn ($t) => $t->where('gear_issue_type', $filters['gear']));
        }

        if ($filters['min_catch'] !== '') {
            $query = $query->whereHas('trip', fn ($t) => $t->where('catch_count', '>=', (int) $filters['min_catch']));
        }

        if ($filters['min_price'] !== '') {
            $query = $query->whereHas('trip', fn ($t) => $t->where('market_price', '>=', (float) $filters['min_price']));
        }

        if ($filters['risk'] !== '') {
            $query = $query->where('risk_warning', $filters['risk']);
        }

        return view('recommendations', [
            'recommendations' => $query->take(50)->get(),
            'filters' => $filters,
            'profile' => $user->profile,
            'weatherOptions' => Trip::WEATHERS,
            'gearOptions' => Trip::GEAR_ISSUES,
        ]);
    }
}
