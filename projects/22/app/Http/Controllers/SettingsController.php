<?php

namespace App\Http\Controllers;

use App\Models\FeaturedListing;
use App\Models\PromoCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: default neighborhood, default goal keyword,
     * account email, and the pack unlock state.
     */
    public function show(): View
    {
        $user = request()->user();

        return view('settings', [
            'user' => $user,
            'neighborhoods' => \App\Models\Action::distinct()->pluck('neighborhood')->sort(),
            'goals' => \App\Models\GoalKeyword::orderBy('keyword')->pluck('keyword'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'default_neighborhood' => ['nullable', 'string', 'max:255'],
            'default_goal' => ['nullable', 'string', 'max:64'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }

    /**
     * Redeem a promo code. A valid, active code unlocks the 30-action
     * Cincinnati pack; an invalid one changes nothing.
     */
    public function unlock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'promo_code' => ['required', 'string', 'max:64'],
        ]);

        $code = strtoupper(trim($validated['promo_code']));

        $promo = PromoCode::where('code', $code)->where('active', true)->first();

        if (! $promo) {
            return redirect()->route('settings')
                ->with('error', 'That code isn\'t valid.');
        }

        $request->user()->update(['promo_unlocked' => true]);

        return redirect()->route('settings')
            ->with('status', 'Unlocked: '.$promo->pack_name.'.');
    }
}
