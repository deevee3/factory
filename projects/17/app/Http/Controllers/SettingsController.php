<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account: the WorkOS profile, the plan this account has, and the audits
     * it has run. Email is managed by WorkOS and shown read-only.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'plan' => $user->plan(),
            'grants' => $user->planGrants()->latest()->get(),
            'audits' => $user->audits()->latest()->get(),
        ]);
    }

    /**
     * Update the display name. Nothing else is editable here — email and
     * password live in WorkOS.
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
