<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account and taste profile. Email is managed by Albert Pass and shown
     * read-only; there is no local password.
     */
    public function show(): View
    {
        return view('settings', [
            'user' => Auth::user(),
            'profile' => Auth::user()->profile(),
            'tags' => Tag::orderBy('id')->get(),
        ]);
    }

    /**
     * Save taste tags, dietary need, budget preference and saved city into
     * recommender_profiles.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'taste_tags' => ['required', 'string', 'max:255'],
            'dietary_need' => ['required', 'string', 'max:60'],
            'budget_preference' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:120'],
        ]);

        $user = Auth::user();
        $user->update(['name' => $validated['name']]);

        $user->profile()->update([
            'taste_tags' => $validated['taste_tags'],
            'dietary_need' => $validated['dietary_need'],
            'budget_preference' => $validated['budget_preference'],
            'city' => $validated['city'],
        ]);

        return redirect()->route('settings')
            ->with('status', 'Taste profile saved.');
    }
}
