<?php

namespace App\Http\Controllers;

use App\Models\Calculation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account: the WorkOS identity, plan status, and saved calculations.
     * There is no password field here — WorkOS (Albert Pass) handles sign-in.
     */
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'plan' => $user->planName(),
            'calculationCount' => Calculation::where('user_id', $user->id)->count(),
        ]);
    }

    /**
     * Update the display name. Email lives in WorkOS and is read-only here.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update(['name' => $validated['name']]);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }
}
