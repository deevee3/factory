<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentHistory;
use App\Models\Checklist;
use App\Models\IncomeEstimate;
use App\Models\PlanAccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PlanController extends Controller
{
    /**
     * The plan for the user's most recent assessment.
     */
    public function index(): \Illuminate\Http\RedirectResponse
    {
        $assessment = Assessment::forUser(Auth::id());

        if (! $assessment) {
            return redirect()->route('assessments.create')
                ->with('error', 'No saved assessment yet — answer the 10 questions to generate a plan.');
        }

        return redirect()->route('plan.show', $assessment);
    }

    /**
     * The generated plan: path, matched rule, scoring detail, income estimate
     * and assumptions. Alternative path scores are a paid-plan feature.
     */
    public function show(Assessment $assessment): View
    {
        if ($assessment->user_id !== Auth::id()) {
            abort(403, 'That plan belongs to someone else.');
        }

        AssessmentHistory::create([
            'user_id' => Auth::id(),
            'assessment_id' => $assessment->id,
            'opened_at' => now(),
        ]);

        $checklist = $assessment->checklist;

        if (! $checklist) {
            $checklist = Checklist::generateFor($assessment);
        }

        $estimate = IncomeEstimate::where('path_id', $assessment->path_id)->first();

        return view('plan', [
            'assessment' => $assessment,
            'checklist' => $checklist,
            'scores' => $assessment->scores->map(fn ($score) => [
                'path' => $score->path?->name,
                'score' => $score->score,
                'why' => $score->why,
            ])->all(),
            'estimate' => $estimate,
            'paid' => PlanAccess::isPaid(Auth::id()),
        ]);
    }
}
