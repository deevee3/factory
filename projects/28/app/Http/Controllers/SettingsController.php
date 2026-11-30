<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: profile, billing history, and sign out. Sign-in is
     * WorkOS (Albert Pass), so the email is shown read-only.
     */
    public function show(): View
    {
        $user = request()->user();

        return view('settings', [
            'user' => $user,
            'orders' => $user->orders()->with('product')->get(),
            'licenses' => $user->licenses()->with('product')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }
}
