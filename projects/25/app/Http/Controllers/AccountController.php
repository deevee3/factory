<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Account settings (PRD page "Account settings"): a signed-in user updates
 * their own name, email, and notification preferences. The role column is
 * shown here and changed by an org admin in Settings, so no one can grant
 * themselves access to another org.
 */
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.show', [
            'user' => $request->user(),
            'org' => $request->user()->org,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'notification_preferences' => ['boolean'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'notification_preferences' => $request->boolean('notification_preferences'),
        ]);

        return redirect()->route('account.show')->with('status', 'Account saved.');
    }
}
