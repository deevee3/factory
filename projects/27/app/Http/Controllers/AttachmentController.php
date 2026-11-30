<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Task;
use App\Services\DocumentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Attachments page: upload, download, and delete receipts, confirmations,
 * and bill PDFs. Downloads check task ownership before serving the file.
 */
class AttachmentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $tasks = $user->isAgent()
            ? Task::where('user_id', $user->id)
                ->orWhere('assigned_agent_id', $user->id)
                ->get()
            : $user->tasks()->get();

        return view('attachments', [
            'documents' => Document::wherein('task_id', $tasks->pluck('id'))
                ->orderBy('created_at', 'desc')
                ->get(),
            'tasks' => $tasks,
        ]);
    }

    public function store(Request $request, DocumentStore $documents): RedirectResponse
    {
        $validated = $request->validate([
            'task_id' => ['required', 'integer'],
            'document' => ['required', 'file', 'max:8192'],
        ]);

        $task = Task::find($validated['task_id']);
        $user = $request->user();

        if (! $task) {
            return redirect()->route('attachments')
                ->with('error', 'That task does not exist.');
        }

        if (! $task->isOwnedBy($user) && ! $user->isAgent()) {
            abort(403, 'You can only attach documents to your own tasks.');
        }

        if (! $documents->store($task, $request->file('document'), $user)) {
            return redirect()->route('attachments')
                ->with('error', 'That file type is not accepted. HoldKeeper stores PDF, PNG, JPG, and TXT.');
        }

        return redirect()->route('attachments')
            ->with('status', 'Document stored.');
    }

    public function download(Request $request, Document $document)
    {
        if (! (new DocumentStore())->canRead($document, $request->user())) {
            abort(403, 'That document belongs to another task.');
        }

        if (! Storage::disk('local')->exists($document->storage_path)) {
            abort(404, 'The stored file is no longer on the host.');
        }

        return Storage::disk('local')->download($document->storage_path, $document->filename);
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $user = $request->user();
        $task = $document->task;

        if (! $task) {
            abort(404, 'That document has no task.');
        }

        if (! $task->isOwnedBy($user) && $document->uploaded_by !== $user->id && ! $user->isAdmin()) {
            abort(403, 'Only the task owner, the uploader, or an admin can delete a document.');
        }

        Storage::disk('local')->delete($document->storage_path);
        $document->delete();

        return redirect()->route('attachments')
            ->with('status', 'Document deleted.');
    }
}
