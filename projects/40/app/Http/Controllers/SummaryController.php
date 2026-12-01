<?php

namespace App\Http\Controllers;

use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SummaryController extends Controller
{
    /**
     * The weekly summary: relationship, stress, mood and conflict scores plus
     * the plain text the couple can copy.
     */
    public function weekly(Request $request): View
    {
        $couple = $request->user()->couple;

        if (! $couple) {
            return redirect()->route('couple.show')
                ->with('error', 'Create your couple profile before the first summary.');
        }

        return view('summary-weekly', [
            'couple' => $couple,
            'summary' => RuleEngine::weeklySummary($couple),
        ]);
    }

    /**
     * The monthly summary. Generated for Pilot subscribers and reviewed by
     * Den staff before it reads as signed off.
     */
    public function monthly(Request $request): View
    {
        $user = $request->user();
        $couple = $user->couple;

        if (! $couple) {
            return redirect()->route('couple.show')
                ->with('error', 'Create your couple profile before the first summary.');
        }

        if (! $user->isPilot()) {
            return view('summary-monthly', [
                'couple' => $couple,
                'summary' => null,
            ]);
        }

        return view('summary-monthly', [
            'couple' => $couple,
            'summary' => RuleEngine::monthlySummary($couple),
        ]);
    }
}
