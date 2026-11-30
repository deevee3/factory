<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: WorkOS profile, plan status, audit history, sign out.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'profile' => $user->profile,
            'audits' => $user->audits,
        ]);
    }

    /**
     * Save the profile fields. The WorkOS identity (the email the user signs
     * in with) is managed in WorkOS and shown read-only.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $user->update(['display_name' => trim($validated['name'])]);

        Profile::updateOrCreate(
            ['workos_user_id' => $user->workos_id],
            ['name' => trim($validated['name'])]
        );

        return redirect()->route('settings')
            ->with('status', 'Profile saved.');
    }
}
