<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account and season settings. The WorkOS identity (email) is managed in
     * Albert Pass and shown read-only; co-op and season dates are stored in
     * lobster_profiles.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'profile' => $user->profile,
            'subscription' => $user->subscription('default'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->profile;

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'co_op_name' => ['required', 'string', 'max:255'],
            'season_start' => ['nullable', 'date'],
            'season_end' => ['nullable', 'date'],
        ]);

        if ($validated['season_start'] && $validated['season_end']
            && $validated['season_start'] > $validated['season_end']) {
            return redirect()->route('settings')
                ->with('error', 'The season end date must be after the season start date.');
        }

        $user->update(['display_name' => $validated['display_name']]);

        if ($profile) {
            $profile->update([
                'display_name' => $validated['display_name'],
                'co_op_name' => $validated['co_op_name'],
                'season_start' => $validated['season_start'] ?: null,
                'season_end' => $validated['season_end'] ?: null,
            ]);
        }

        return redirect()->route('settings')
            ->with('status', 'Account and season settings saved.');
    }
}
