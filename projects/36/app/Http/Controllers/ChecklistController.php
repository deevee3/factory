<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChecklistController extends Controller
{
    public function index(): View
    {
        $assessment = Assessment::forUser(Auth::id());

        if (! $assessment) {
            return view('checklist', [
                'checklist' => null,
                'progress' => null,
                'assessment' => null,
            ]);
        }

        $checklist = $assessment->checklist ?? Checklist::generateFor($assessment);

        return view('checklist', [
            'checklist' => $checklist,
            'progress' => $checklist->progress(),
            'assessment' => $assessment,
        ]);
    }

    /**
     * Mark an item complete (or reopen it) and store the user's note.
     */
    public function complete(Request $request, ChecklistItem $item): RedirectResponse
    {
        $checklist = $item->checklist;

        if (! $checklist || $checklist->assessment->user_id !== Auth::id()) {
            abort(403, 'That checklist item is not yours.');
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'done' => ['boolean'],
        ]);

        $done = $request->boolean('done', $item->status !== 'done');

        $item->update([
            'status' => $done ? 'done' : 'open',
            'notes' => $validated['notes'] ?? $item->notes,
            'completed_at' => $done ? now() : null,
        ]);

        return redirect()->route('checklist')
            ->with('status', $done ? 'Item marked complete.' : 'Item reopened.');
    }
}
