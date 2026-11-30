<?php

namespace App\Http\Controllers;

use App\Models\TaskEvent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Settings/account: profile, the connected WorkOS email, the plan and credit
 * balance, notification preferences, the Stripe portal link — plus role
 * management for admins (the PRD's "admin changes role in settings").
 */
class SettingsController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'staff' => User::wherein('role', ['agent', 'admin'])->orderBy('email')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'notify_queued' => ['boolean'],
            'notify_needs_user' => ['boolean'],
            'notify_outcome' => ['boolean'],
        ]);

        $user = $request->user();

        $user->update([
            'name' => $validated['name'],
            'notification_preferences' => [
                'queued' => $request->boolean('notify_queued'),
                'needs_user' => $request->boolean('notify_needs_user'),
                'outcome' => $request->boolean('notify_outcome'),
            ],
        ]);

        return redirect()->route('settings')
            ->with('status', 'Settings saved.');
    }

    /**
     * Admin-only: change a user's app role (user / agent / admin), which is
     * what the agent desk and rule editor middleware check.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'in:user,agent,admin'],
        ]);

        $user->update(['role' => $validated['role']]);

        TaskEvent::record(null, $request->user(), 'role',
            $request->user()->name.' set '.$user->email.' to role '.$validated['role'].'.');

        return redirect()->route('settings')
            ->with('status', 'Role updated for '.$user->email.'.');
    }
}
