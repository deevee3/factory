<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SettingsController extends Controller
{
    /**
     * Account settings: profile, plan, sprint history export, Stripe portal.
     * Email is managed by WorkOS and shown read-only.
     */
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'billing' => $user->billingRecords()->latest()->get(),
            'sprintCount' => $user->sprints()->count(),
        ]);
    }

    /**
     * Update display name and the learner's stated goal.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'goal' => ['nullable', 'string', 'max:500'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }

    /**
     * Download this learner's sprint history as CSV, straight from the
     * shared database.
     */
    public function export(Request $request): Response
    {
        $user = $request->user();

        $rows = $user->sprints()->with('rule', 'items', 'artifact')->orderBy('created_at')->get();
        $quote = fn (string $value): string => '"'.str_replace('"', '""', $value).'"';

        $handle = fopen('php://temp', 'w+');
        fwrite($handle, "started_at,goal,goal_category,level,time_hours,status,progress_percent,checklist_done,checklist_total,checkpoint,artifact_title,artifact_status,review_status,completed_at\n");

        foreach ($rows as $sprint) {
            fwrite($handle, implode(',', [
                $sprint->created_at->toIso8601String(),
                $quote($sprint->goal_text),
                $quote($sprint->rule?->goal_category ?? ''),
                $quote($sprint->level),
                $sprint->time_hours,
                $sprint->status,
                $sprint->progress_percent,
                $sprint->items->where('completed', true)->count(),
                $sprint->items->count(),
                $quote($sprint->rule?->checkpoint ?? ''),
                $quote($sprint->artifact?->title ?? ''),
                $sprint->artifact ? 'submitted' : 'none',
                $sprint->artifact?->review_status ?? 'none',
                $sprint->completed_at ? $sprint->completed_at->toIso8601String() : '',
            ])."\n");
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="sprintloop-history-'.$user->id.'.csv"',
        ]);
    }
}
