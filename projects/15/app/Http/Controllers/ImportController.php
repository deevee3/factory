<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\CalendarEvent;
use App\Models\Export;
use App\Models\Import;
use App\Models\InboxMessage;
use App\Models\Task;
use App\Services\Importer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        return view('imports/index', [
            'user' => $user,
            'profile' => $user->profile,
            'importCount' => Import::where('user_id', $user->id)->count(),
            'imports' => Import::where('user_id', $user->id)->orderBy('created_at', 'desc')->get(),
            'sources' => $user->sources()->orderBy('imported_at', 'desc')->get(),
        ]);
    }

    /**
     * Accept a CSV, JSON, or ICS file, validate the columns, and create the
     * calendar/inbox/task rows.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:2048'],
            'source_type' => ['required', 'in:inbox,calendar,tasks'],
        ]);

        $profile = $user->ensureProfile();

        if (! $profile->hasImportQuota()) {
            return redirect()->route('imports.index')
                ->with('error', 'The Free plan allows '.$profile->import_limit.' import(s). You have used them all — upgrade to Pro for unlimited imports.');
        }

        $file = $request->file('file');

        $import = (new Importer())->import(
            $user,
            $file->get(),
            $file->getClientOriginalName(),
            $validated['source_type'],
        );

        Action::record($user, 'import', $import->status, [
            'file' => $import->file_name,
            'rows' => $import->rows_imported,
            'source' => $validated['source_type'],
        ]);

        return redirect()->route('imports.index')
            ->with($import->status === 'imported' ? 'status' : 'error',
                $import->status === 'imported'
                    ? 'Imported '.$import->rows_imported.' row(s) from '.$import->file_name.'.'
                    : 'Import failed: '.$import->error);
    }

    /**
     * Retry reprocesses the stored file content.
     */
    public function retry(Import $import): RedirectResponse
    {
        abort_if($import->user_id !== Auth::id(), 404);

        $user = Auth::user();

        $reprocessed = (new Importer())->retry($user, $import);

        Action::record($user, 'import', $reprocessed->status, [
            'file' => $reprocessed->file_name,
            'rows' => $reprocessed->rows_imported,
            'retry' => true,
        ]);

        return redirect()->route('imports.index')
            ->with('status', 'Retry of '.$reprocessed->file_name.': '.$reprocessed->status.' ('.$reprocessed->rows_imported.' row(s)).');
    }

    /**
     * Download a sample file built from the seed rows already in the database.
     */
    public function sample(string $source): Response
    {
        $user = Auth::user();

        $rows = match ($source) {
            'calendar' => CalendarEvent::where('user_id', $user->id)
                ->orderBy('start_at')
                ->get()
                ->map(fn (CalendarEvent $e) => [$e->title, $e->start_at->format('Y-m-d H:i'), $e->end_at?->format('Y-m-d H:i'), $e->attendees, $e->status])
                ->all(),
            'tasks' => Task::where('user_id', $user->id)
                ->orderBy('due_at')
                ->get()
                ->map(fn (Task $t) => [$t->title, $t->due_at?->format('Y-m-d H:i'), $t->priority, $t->status])
                ->all(),
            default => InboxMessage::where('user_id', $user->id)
                ->orderBy('received_at')
                ->get()
                ->map(fn (InboxMessage $m) => [$m->sender, $m->subject, $m->body, $m->received_at->format('Y-m-d H:i'), $m->status])
                ->all(),
        };

        $header = match ($source) {
            'calendar' => ['title', 'start_at', 'end_at', 'attendees', 'status'],
            'tasks' => ['title', 'due_at', 'priority', 'status'],
            default => ['sender', 'subject', 'body', 'received_at', 'status'],
        };

        Export::create([
            'user_id' => $user->id,
            'file_name' => 'afterthought-'.$source.'-sample.csv',
            'file_type' => 'csv',
            'rows_exported' => count($rows),
        ]);

        $csv = implode(',', $header)."\n";

        foreach ($rows as $row) {
            $csv .= implode(',', array_map(fn ($value) => '"'.str_replace('"', '""', (string) $value).'"', $row))."\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="afterthought-'.$source.'-sample.csv"',
        ]);
    }
}
