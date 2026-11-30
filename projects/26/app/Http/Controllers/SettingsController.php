<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings. Email sign-in is managed by WorkOS; the contact
     * email shown on plain pages is this app's own setting.
     */
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'settings' => $user->settings(),
        ]);
    }

    /**
     * Update the contact email used on plain pages. Only a valid email is
     * saved.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
        ]);

        $user = $request->user();

        if (! empty($validated['name'])) {
            $user->update(['name' => $validated['name']]);
        }

        $settings = $user->settings();
        $settings->update([
            'contact_email' => $validated['contact_email'],
            'billing_status' => $settings->billing_status ?: 'none',
        ]);

        return redirect()->route('settings')
            ->with('status', 'Settings saved. Plain pages will use '.$validated['contact_email'].'.');
    }
}
