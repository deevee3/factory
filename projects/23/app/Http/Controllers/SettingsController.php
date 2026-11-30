<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings plus the household profile. Email is managed by
     * WorkOS and shown read-only.
     */
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'workspace' => $user->ensureWorkspace(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_name' => ['required', 'string', 'max:120'],
            'workspace_name' => ['required', 'string', 'max:120'],
        ]);

        $request->user()->update(['name' => $validated['name']]);

        $workspace = $request->user()->ensureWorkspace();
        $workspace->update([
            'parent_name' => $validated['parent_name'],
            'workspace_name' => $validated['workspace_name'],
        ]);

        return redirect()->route('settings')->with('status', 'Settings saved.');
    }
}
