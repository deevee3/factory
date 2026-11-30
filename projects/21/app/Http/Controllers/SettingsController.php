<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Account page: the WorkOS identity, the plan, the membership status, and
 * sign out. Only the display name is editable here — the identity itself
 * lives in the shared Albert Pass WorkOS application.
 */
class SettingsController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'membership' => Membership::where('user_id', $user->id)->orderByDesc('updated_at')->first(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('settings')->with('status', 'Account updated.');
    }
}
