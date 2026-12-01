<?php

namespace App\Http\Controllers;

use App\Models\Conflict;
use App\Models\Keyword;
use App\Services\RuleEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConflictController extends Controller
{
    /**
     * Conflict mode: the couple writes the issue, what each partner needs,
     * and one next step.
     */
    public function show(Request $request): View
    {
        $couple = $request->user()->couple;

        if (! $couple) {
            return redirect()->route('couple.show')
                ->with('error', 'Create your couple profile before using conflict mode.');
        }

        return view('conflict', [
            'couple' => $couple,
            'conflicts' => $couple->conflicts()->get(),
            'keywords' => Keyword::all(),
            'template' => null,
            'hits' => 0,
        ]);
    }

    /**
     * Store the conflict, score its keywords against the stored keyword map,
     * run the rules, and fill the conflict template.
     */
    public function store(Request $request): View
    {
        $couple = $request->user()->couple;

        if (! $couple) {
            return redirect()->route('couple.show')
                ->with('error', 'Create your couple profile before using conflict mode.');
        }

        $validated = $request->validate([
            'issue_text' => ['required', 'string', 'max:1000'],
            'partner_a_need' => ['nullable', 'string', 'max:500'],
            'partner_b_need' => ['nullable', 'string', 'max:500'],
            'next_step' => ['nullable', 'string', 'max:500'],
        ]);

        $conflict = Conflict::create([
            'couple_id' => $couple->id,
            'issue_text' => $validated['issue_text'],
            'partner_a_need' => $validated['partner_a_need'],
            'partner_b_need' => $validated['partner_b_need'],
            'next_step' => $validated['next_step'],
        ]);

        $hits = RuleEngine::conflictKeywordHits($conflict->issue_text);

        RuleEngine::runForCouple($couple);

        $template = RuleEngine::conflictTemplate(
            $conflict->issue_text,
            $conflict->partner_a_need ?? '',
            $conflict->partner_b_need ?? '',
            $conflict->next_step ?? ''
        );

        return view('conflict', [
            'couple' => $couple,
            'conflicts' => $couple->conflicts()->get(),
            'keywords' => Keyword::all(),
            'template' => $template,
            'hits' => $hits,
        ]);
    }
}
