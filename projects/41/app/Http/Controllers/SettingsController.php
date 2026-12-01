<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account: profile, connected expenses, billing status, database mode.
     * Email is managed by WorkOS; the shared-database connection is env-driven.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'expenses' => Expense::where('user_id', $user->id)
                ->where('active', true)
                ->orderBy('created_at', 'desc')
                ->get(),
            'expenseCount' => Expense::where('user_id', $user->id)->where('active', true)->count(),
            'sharedDbEnabled' => (bool) config('factory.shared_db_enabled'),
            'schema' => config('factory.schema'),
        ]);
    }

    /**
     * Update the display name. Nothing else is editable here — email and
     * password live in WorkOS, and billing is handled by Stripe.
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
