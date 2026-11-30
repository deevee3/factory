<?php

namespace App\Http\Controllers;

use App\Models\BillingSubscription;
use App\Models\CalendarEvent;
use App\Models\InboxMessage;
use App\Models\RuleRun;
use App\Models\Suggestion;
use App\Models\Task;
use App\Services\RuleEngine;
use App\Support\DemoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController
{
    /**
     * Signed-in home: today's top suggestions, pending actions, imported source
     * counts, the next scheduled rule run, and quick filters. Suggestions arrive
     * from stored rows — there is no prompt box here.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $status = $request->query('status', 'open');
        $signal = $request->query('signal');

        $query = Suggestion::where('user_id', $user->id);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($signal) {
            $query->where('signal', $signal);
        }

        $suggestions = $query->orderBy('score', 'desc')->orderBy('created_at', 'desc')->limit(10)->get();

        $lastRun = RuleRun::where('user_id', $user->id)->latest('started_at')->first();

        return view('dashboard', [
            'user' => $user,
            'profile' => $user->profile,
            'subscription' => $user->subscription('default'),
            'billingRecord' => BillingSubscription::forUser($user),
            'suggestions' => $suggestions,
            'status' => $status,
            'signal' => $signal,
            'signals' => Suggestion::where('user_id', $user->id)->distinct()->pluck('signal'),
            'openCount' => Suggestion::where('user_id', $user->id)->where('status', 'open')->count(),
            'pendingReminders' => $user->reminders()->where('status', 'scheduled')->count(),
            'inboxUnread' => InboxMessage::where('user_id', $user->id)->where('status', 'unread')->count(),
            'calendarUpcoming' => CalendarEvent::where('user_id', $user->id)->where('start_at', '>=', now())->count(),
            'tasksOpen' => Task::where('user_id', $user->id)->where('status', '!=', 'done')->count(),
            'lastRun' => $lastRun,
            'scheduleMinutes' => (int) config('factory.rule_schedule_minutes'),
        ]);
    }

    /**
     * Run the rule engine now. Free users run the rules manually; scheduled runs
     * are handled by the Laravel scheduler for Pro users.
     */
    public function runRules(): RedirectResponse
    {
        $user = Auth::user();

        DemoData::seed($user);

        $created = (new RuleEngine())->run($user);

        return redirect()->route('dashboard')
            ->with('status', $created > 0
                ? "I looked through your calendar, inbox, and tasks — ${created} new suggestion(s)."
                : 'I looked through your calendar, inbox, and tasks — nothing new needs your attention.');
    }
}
