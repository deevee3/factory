<?php

namespace App\Http\Controllers;

use App\Services\DatabaseStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: the Albert Pass (WorkOS) identity, the app status, and
     * whether the shared iMac database is connected.
     */
    public function show(Request $request, DatabaseStatus $db): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'appStatus' => config('app.name').' is running in '.config('app.env').' mode at '.config('app.url'),
            'databaseStatus' => $db->summary(),
            'roomCount' => $db->reachable() ? $user->rooms()->count() : 0,
        ]);
    }

    /**
     * Update the display name. Identity and email are managed in Albert Pass,
     * so nothing else is editable here.
     */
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
