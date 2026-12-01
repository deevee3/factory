<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
use App\Models\Conflict;
use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CheckInController extends Controller
{
    /**
     * The daily check-in form for the current couple.
     */
    public function show(Request $request): View
    {
        $couple = $request->user()->couple;

        if (! $couple) {
            return redirect()->route('couple.show')
                ->with('error', 'Create your couple profile before the first check-in.');
        }

        return view('check-in', [
            'couple' => $couple,
            'today' => Carbon::today()->toDateString(),
            'checkIns' => $couple->checkIns()->whereDate('day', '>=', Carbon::today()->subDays(6))->get(),
        ]);
    }

    /**
     * Store the check-in, run the stored rules, and show the suggested action.
     *
     * Optional conflict text becomes a conflict row, so the keyword rules and
     * the conflict score both see it (PRD data model keeps conflict text in
     * tether_conflicts).
     */
    public function store(Request $request): RedirectResponse
    {
        $couple = $request->user()->couple;

        if (! $couple) {
            return redirect()->route('couple.show')
                ->with('error', 'Create your couple profile before the first check-in.');
        }

        $validated = $request->validate([
            'partner' => ['required', 'in:A,B'],
            'day' => ['nullable', 'date'],
            'mood' => ['required', 'integer', 'min:1', 'max:5'],
            'stress' => ['required', 'integer', 'min:1', 'max:5'],
            'concern' => ['nullable', 'string', 'max:500'],
            'need' => ['nullable', 'string', 'max:500'],
            'conflict_text' => ['nullable', 'string', 'max:1000'],
        ]);

        $day = $validated['day'] ?? Carbon::today()->toDateString();

        $checkIn = CheckIn::updateOrCreate(
            [
                'couple_id' => $couple->id,
                'partner' => $validated['partner'],
                'day' => $day,
            ],
            [
                'mood' => $validated['mood'],
                'stress' => $validated['stress'],
                'concern' => $validated['concern'],
                'need' => $validated['need'],
            ]
        );

        $conflictText = trim((string) ($validated['conflict_text'] ?? ''));

        if ($conflictText !== '') {
            Conflict::create([
                'couple_id' => $couple->id,
                'issue_text' => $conflictText,
            ]);
        }

        $created = RuleEngine::runForCouple($couple);

        if ($created === []) {
            return redirect()->route('dashboard')
                ->with('status', 'Check-in saved for partner '.$checkIn->partner.'. No rule triggered yet.');
        }

        return redirect()->route('action.show', $created[0]->id)
            ->with('status', 'Check-in saved. Tether suggests a '.$created[0]->action_type.'.');
    }
}
