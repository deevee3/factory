<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\Import;
use App\Models\InboxMessage;
use App\Models\Suggestion;
use App\Services\Importer;
use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InboxController extends Controller
{
    /**
     * Imported inbox messages with sender, subject, received date, status and
     * the rules that hit them.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = InboxMessage::where('user_id', $user->id);

        if ($request->query('status') && $request->query('status') !== 'all') {
            $query->where('status', $request->query('status'));
        }

        $messages = $query->orderBy('received_at', 'desc')->get();

        $engine = new RuleEngine();

        return view('inbox/index', [
            'user' => $user,
            'messages' => $messages,
            'hits' => array_map(fn (InboxMessage $m) => $engine->ruleNamesMatching($user, $m->sender.' '.$m->subject), $messages->all()),
            'status' => $request->query('status', 'all'),
            'imports' => Import::where('user_id', $user->id)->where('source_type', 'inbox')->orderBy('created_at', 'desc')->get(),
        ]);
    }

    /**
     * Open a message: body plus the suggestions generated from it.
     */
    public function show(InboxMessage $message): View
    {
        abort_if($message->user_id !== Auth::id(), 404);

        $user = Auth::user();
        $engine = new RuleEngine();

        return view('inbox/show', [
            'user' => $user,
            'message' => $message,
            'rules' => $engine->matchingRules($user, $message->sender.' '.$message->subject.' '.$message->body),
            'suggestions' => Suggestion::where('user_id', $user->id)
                ->where('body', 'like', '%'.$message->subject.'%')
                ->orderBy('score', 'desc')
                ->get(),
        ]);
    }

    /**
     * Mark a message read or unread.
     */
    public function setStatus(Request $request, InboxMessage $message): RedirectResponse
    {
        abort_if($message->user_id !== Auth::id(), 404);

        $validated = $request->validate([
            'status' => ['required', 'in:read,unread'],
        ]);

        $message->update(['status' => $validated['status']]);

        return redirect()->route('inbox.show', $message)
            ->with('status', 'Message marked '.$validated['status'].'.');
    }

    /**
     * Import a CSV or JSON inbox export into Postgres.
     */
    public function import(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:2048'],
        ]);

        $profile = $user->ensureProfile();

        if (! $profile->hasImportQuota()) {
            return redirect()->route('inbox.index')
                ->with('error', 'The Free plan allows '.$profile->import_limit.' import(s). You have used them all — upgrade to Pro for unlimited imports.');
        }

        $import = (new Importer())->import(
            $user,
            $request->file('file')->get(),
            $request->file('file')->getClientOriginalName(),
            'inbox',
        );

        Action::record($user, 'import', $import->status, [
            'file' => $import->file_name,
            'rows' => $import->rows_imported,
            'source' => 'inbox',
        ]);

        return redirect()->route('inbox.index')
            ->with($import->status === 'imported' ? 'status' : 'error',
                $import->status === 'imported'
                    ? 'Imported '.$import->rows_imported.' message(s) from '.$import->file_name.'.'
                    : 'Import failed: '.$import->error);
    }
}
