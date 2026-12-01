<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: the WorkOS-linked profile plus the session
     * preferences that shape the next session.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'preferences' => $user->preferences(),
            'contentTypes' => ContentType::list(),
        ]);
    }

    /**
     * Save profile and preferences to the shared database.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'default_content_type_id' => ['nullable', 'integer'],
            'default_duration_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
            'distraction_label_1' => ['required', 'string', 'max:60'],
            'distraction_label_2' => ['required', 'string', 'max:60'],
        ]);

        if ($validated['default_content_type_id'] && ! ContentType::find($validated['default_content_type_id'])) {
            return redirect()->route('settings')
                ->with('error', 'That content type no longer exists. Pick one of the listed types.');
        }

        $user->update(['name' => $validated['name']]);

        $user->preferences()->update([
            'default_content_type_id' => $validated['default_content_type_id'],
            'default_duration_minutes' => $validated['default_duration_minutes'],
            'distraction_label_1' => $validated['distraction_label_1'],
            'distraction_label_2' => $validated['distraction_label_2'],
        ]);

        return redirect()->route('settings')
            ->with('status', 'Settings saved. Your next session uses these defaults.');
    }
}
