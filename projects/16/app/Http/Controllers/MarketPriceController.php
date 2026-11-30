<?php

namespace App\Http\Controllers;

use App\Models\MarketPrice;
use App\Models\Trip;
use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketPriceController extends Controller
{
    /**
     * Market price per trip: what the dock is paying, and the trips that are
     * still missing a price.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('market_prices', [
            'trips' => Trip::forUser($user)->get(),
            'prices' => MarketPrice::whereHas('trip', fn ($query) => $query->where('user_id', $user->id))
                ->latest('recorded_at')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'trip_id' => ['required', 'integer'],
            'price_per_lb' => ['required', 'numeric', 'min:0', 'max:200'],
            'source_note' => ['nullable', 'string', 'max:255'],
        ]);

        $trip = Trip::where('id', $validated['trip_id'])->where('user_id', $user->id)->first();

        if (! $trip) {
            return redirect()->route('market_prices.index')->with('error', 'That trip is not yours.');
        }

        MarketPrice::create([
            'trip_id' => $trip->id,
            'price_per_lb' => $validated['price_per_lb'],
            'source_note' => $validated['source_note'] ?? null,
            'recorded_at' => now(),
        ]);

        // The stored price is what the recommendation calculations use.
        $trip->update(['market_price' => $validated['price_per_lb']]);

        (new RuleEngine())->runForTrip($trip);

        return redirect()->route('market_prices.index')
            ->with('status', 'Market price recorded for '.$trip->location.'. Recommendations refreshed.');
    }
}
