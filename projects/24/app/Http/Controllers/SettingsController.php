<?php

namespace App\Http\Controllers;

use App\Models\SavedItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: the WorkOS profile is read-only, the app fields
     * (display name and plan choice) are editable.
     */
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'settings' => $user->syncPlan(),
            'savedCount' => SavedItem::where('user_id', $user->id)->count(),
        ]);
    }

    /**
     * Save the editable app fields. The plan choice is stored in
     * serendipity_user_settings; Pilot features still require an active
     * Stripe subscription, so choosing Pilot here never unlocks anything
     * that has not been paid for.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'plan' => ['required', 'string', 'in:free,pilot'],
        ]);

        $user = $request->user();
        $user->update(['name' => $validated['name']]);

        $settings = $user->syncPlan();

        if ($validated['plan'] === 'free') {
            $settings->update(['plan' => 'free']);
            $message = 'Account updated. You are on the Free plan: the 20-card deck, reactions, saves, and history.';
        } else {
            $settings->update(['plan' => $settings->subscription_status === 'active' ? 'pilot' : 'free']);
            $message = $settings->subscription_status === 'active'
                ? 'Account updated. Pilot is active: weekly card sets and exports are unlocked.'
                : 'Account updated. Pilot needs an active Stripe subscription — start it on the Billing page.';
        }

        return redirect()->route('settings')->with('status', $message);
    }
}
