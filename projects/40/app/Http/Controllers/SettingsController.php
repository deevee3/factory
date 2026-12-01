<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account: WorkOS email (read-only), plan, subscription status, and the
     * buttons for billing, export and sign out.
     */
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'staff' => $user->isStaff(),
        ]);
    }

    /**
     * Update the display name. Email and password live in WorkOS, so they
     * are not editable here.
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
