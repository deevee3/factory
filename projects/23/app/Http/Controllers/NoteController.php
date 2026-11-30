<?php

namespace App\Http\Controllers;

use App\Models\CareNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function index(Request $request): View
    {
        $workspace = $request->user()->ensureWorkspace();

        return view('notes.index', [
            'workspace' => $workspace,
            'notes' => $workspace->notes()->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspace = $request->user()->ensureWorkspace();

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $validated['workspace_id'] = $workspace->id;

        CareNote::create($validated);

        return redirect()->route('notes')->with('status', 'Note saved.');
    }

    public function destroy(Request $request, CareNote $note): RedirectResponse
    {
        $workspace = $request->user()->ensureWorkspace();

        if ($note->workspace_id !== $workspace->id) {
            abort(404);
        }

        $note->delete();

        return redirect()->route('notes')->with('status', 'Note removed.');
    }
}
