<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\CalendarEvent;
use App\Models\InboxMessage;
use App\Models\Profile;
use App\Models\Reminder;
use App\Models\Rule;
use App\Models\RuleRun;
use App\Models\Source;
use App\Models\Suggestion;
use App\Models\Task;
use App\Support\DemoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'profile' => Profile::firstOrCreate(['user_id' => $user->id], ['timezone' => 'UTC', 'plan' => 'free', 'import_limit' => 1]),
            'sources' => $user->sources()->orderBy('imported_at', 'desc')->get(),
        ]);
    }

    /**
     * Save timezone, notification preferences, import limit, and the names of
     * the connected sources.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'max:64'],
            'notifications' => ['nullable', 'array'],
            'notifications.*' => ['in:email,digest,reminders'],
            'import_limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sources' => ['nullable', 'array'],
            'sources.*' => ['string', 'max:120'],
        ]);

        $user->update(['name' => $validated['name']]);

        $profile = Profile::firstOrCreate(['user_id' => $user->id], ['plan' => 'free']);

        // Free plan is capped at one import whatever the field says; Pro is unlimited.
        $importLimit = $profile->isPro() ? null : 1;

        $profile->update([
            'timezone' => $validated['timezone'],
            'notification_preferences' => $validated['notifications'] ?? [],
            'import_limit' => $importLimit,
        ]);

        foreach (($validated['sources'] ?? []) as $id => $name) {
            $source = Source::where('user_id', $user->id)->where('id', (int) $id)->first();

            if ($source && trim($name) !== '') {
                $source->update(['name' => trim($name)]);
            }
        }

        Action::record($user, 'settings', 'saved', [
            'timezone' => $validated['timezone'],
            'import_limit' => $importLimit,
        ]);

        return redirect()->route('settings')->with('status', 'Settings saved.');
    }

    /**
     * Reset demo data: restore the PRD seed records for this user only.
     */
    public function resetDemo(): RedirectResponse
    {
        $user = Auth::user();

        foreach ([Reminder::class, RuleRun::class, Suggestion::class, Task::class, InboxMessage::class, CalendarEvent::class, Rule::class, Source::class] as $model) {
            $model::where('user_id', $user->id)->delete();
        }

        DemoData::seed($user);

        Action::record($user, 'settings', 'demo-reset', ['restored' => 'seed data']);

        return redirect()->route('dashboard')->with('status', 'Demo data restored for your account.');
    }
}
