<?php

namespace App\Http\Controllers;

use App\Models\Action;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ActionController extends Controller
{
    /**
     * A suggested action: type, text, due date, and the two buttons that
     * close it out.
     */
    public function show(Request $request, Action $action): View
    {
        $this->authorizeCouple($request, $action);

        return view('action', [
            'couple' => $request->user()->couple,
            'action' => $action,
        ]);
    }

    /**
     * Complete the action: status becomes completed and the completion time
     * is stored.
     */
    public function complete(Request $request, Action $action): RedirectResponse
    {
        $this->authorizeCouple($request, $action);

        if (! $action->isCompleted()) {
            $action->update([
                'status' => 'completed',
                'completed_at' => Carbon::now(),
            ]);
        }

        return redirect()->route('action.show', $action->id)
            ->with('status', 'Action completed. That counts — note how it felt at the next check-in.');
    }

    /**
     * Save a reflection on the action.
     */
    public function reflect(Request $request, Action $action): RedirectResponse
    {
        $this->authorizeCouple($request, $action);

        $validated = $request->validate([
            'reflection' => ['required', 'string', 'max:2000'],
        ]);

        $action->update(['reflection' => $validated['reflection']]);

        return redirect()->route('action.show', $action->id)
            ->with('status', 'Reflection saved.');
    }

    private function authorizeCouple(Request $request, Action $action): void
    {
        $couple = $request->user()->couple;

        abort_if(! $couple || $couple->id !== $action->couple_id, 404, 'That action is not on your couple record.');
    }
}
