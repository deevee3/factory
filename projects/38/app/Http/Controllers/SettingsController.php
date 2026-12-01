<?php

namespace App\Http\Controllers;

use App\Services\HangoverRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: display name, the hourly value used when a log leaves
     * it blank, the plan, and the WorkOS identity. Email is managed by WorkOS
     * and is shown read-only. Logs can be deleted here.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'losses' => $user->losses()->orderBy('loss_time', 'desc')->get(),
            'defaultHourlyValue' => HangoverRules::DEFAULT_HOURLY_VALUE,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'hourly_value' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        $request->user()->update([
            'display_name' => $validated['display_name'],
            'hourly_value' => $validated['hourly_value'] ?? null,
        ]);

        $hourly = $validated['hourly_value'] ?? null;

        return redirect()->route('settings')->with(
            'status',
            $hourly === null
                ? 'Account updated. Logs left blank will use the $25 hourly fallback.'
                : 'Account updated. Logs left blank will use $'.$hourly.' per hour.'
        );
    }
}
