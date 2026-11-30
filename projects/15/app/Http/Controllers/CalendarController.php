<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\CalendarEvent;
use App\Models\Import;
use App\Models\Task;
use App\Services\Importer;
use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CalendarController extends Controller
{
    /**
     * Imported calendar events: title, start/end, attendees, status, rule hits.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = CalendarEvent::where('user_id', $user->id);

        if ($request->query('status') && $request->query('status') !== 'all') {
            $query->where('status', $request->query('status'));
        }

        $events = $query->orderBy('start_at').get();
        $engine = new RuleEngine();

        return view('calendar/index', [
            'user' => $user,
            'events' => $events,
            'hits' => array_map(fn (CalendarEvent $e) => $engine->ruleNamesMatching($user, $e->title.' '.$e->attendees), $events->all()),
            'status' => $request->query('status', 'all'),
            'imports' => Import::where('user_id', $user->id)->where('source_type', 'calendar')->orderBy('created_at', 'desc')->get(),
        ]);
    }

    /**
     * Import an ICS or CSV calendar export.
     */
    public function import(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:2048'],
        ]);

        $profile = $user->ensureProfile();

        if (! $profile->hasImportQuota()) {
            return redirect()->route('calendar.index')
                ->with('error', 'The Free plan allows '.$profile->import_limit.' import(s). You have used them all — upgrade to Pro for unlimited imports.');
        }

        $import = (new Importer())->import(
            $user,
            $request->file('file')->get(),
            $request->file('file')->getClientOriginalName(),
            'calendar',
        );

        Action::record($user, 'import', $import->status, [
            'file' => $import->file_name,
            'rows' => $import->rows_imported,
            'source' => 'calendar',
        ]);

        return redirect()->route('calendar.index')
            ->with($import->status === 'imported' ? 'status' : 'error',
                $import->status === 'imported'
                    ? 'Imported '.$import->rows_imported.' event(s) from '.$import->file_name.'.'
                    : 'Import failed: '.$import->error);
    }

    /**
     * Add reminder: creates a task for the event and logs the action.
     */
    public function addReminder(Request $request, CalendarEvent $event): RedirectResponse
    {
        abort_if($event->user_id !== Auth::id(), 404);

        $user = Auth::user();

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $title = $validated['note'] ?? 'Follow up: '.$event->title;

        $task = Task::create([
            'user_id' => $user->id,
            'title' => $title,
            'due_at' => $event->start_at,
            'priority' => 'high',
            'status' => 'open',
            'source_id' => $event->source_id,
        ]);

        Action::record($user, 'reminder', 'created', [
            'event' => $event->title,
            'task' => $task->title,
            'due_at' => $event->start_at->toIso8601String(),
        ]);

        return redirect()->route('calendar.index')
            ->with('status', 'Reminder created for '.$event->title.'.');
    }

    /**
     * Snooze event: creates a future review task.
     */
    public function snooze(Request $request, CalendarEvent $event): RedirectResponse
    {
        abort_if($event->user_id !== Auth::id(), 404);

        $user = Auth::user();

        $validated = $request->validate([
            'hours' => ['required', 'integer', 'min:1', 'max:168'],
        ]);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Review '.$event->title,
            'due_at' => now()->addHours($validated['hours']),
            'priority' => 'medium',
            'status' => 'open',
            'source_id' => $event->source_id,
        ]);

        Action::record($user, 'snooze', 'scheduled', [
            'event' => $event->title,
            'task' => $task->title,
            'until' => $task->due_at->toIso8601String(),
        ]);

        return redirect()->route('calendar.index')
            ->with('status', 'Snoozed '.$event->title.' for review in '.$validated['hours'].' h.');
    }
}
