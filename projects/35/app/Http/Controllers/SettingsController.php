<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: display name, neighborhood. Email and WorkOS identity are
     * shown read-only because WorkOS (Albert Pass) owns them.
     */
    public function show(): View
    {
        return view('settings', [
            'user' => request()->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:120'],
            'neighborhood' => ['nullable', 'string', 'max:120'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }
}
