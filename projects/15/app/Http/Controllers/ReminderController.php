<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\Reminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReminderController extends Controller
{
    /**
     * Scheduled reminder actions for accepted suggestions.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('reminders/index', [
            'user' => $user,
            'reminders' => Reminder::where('user_id', $user->id)->orderBy('due_at')->get(),
            'overdue' => Reminder::where('user_id', $user->id)
                ->where('status', '!=', 'completed')
                ->where('due_at', '<=', now())
                ->count(),
        ]);
    }

    public function snooze(Request $request, Reminder $reminder): RedirectResponse
    {
        abort_if($reminder->user_id !== Auth::id(), 404);

        $validated = $request->validate([
            'hours' => ['required', 'integer', 'min:1', 'max:168'],
        ]);

        $reminder->update(['due_at' => now()->addHours($validated['hours']), 'status' => 'snoozed']);

        Action::record(Auth::user(), 'reminder', 'snoozed', [
            'reminder' => $reminder->message,
            'until' => $reminder->due_at->toIso8601String(),
        ]);

        return redirect()->route('reminders.index')->with('status', 'Reminder snoozed for '.$validated['hours'].' h.');
    }

    public function complete(Reminder $reminder): RedirectResponse
    {
        abort_if($reminder->user_id !== Auth::id(), 404);

        $reminder->update(['status' => 'completed']);

        Action::record(Auth::user(), 'reminder', 'completed', ['reminder' => $reminder->message]);

        return redirect()->route('reminders.index')->with('status', 'Reminder completed.');
    }

    public function destroy(Reminder $reminder): RedirectResponse
    {
        abort_if($reminder->user_id !== Auth::id(), 404);

        $message = $reminder->message;
        $reminder->delete();

        Action::record(Auth::user(), 'reminder', 'deleted', ['reminder' => $message]);

        return redirect()->route('reminders.index')->with('status', 'Reminder deleted.');
    }
}
