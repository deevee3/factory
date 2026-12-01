<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Checklist;
use App\Models\Keyword;
use App\Services\RuleEngine;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    private const SAVINGS_BANDS = ['under_10k', '10k_to_50k', 'over_50k'];
    private const NEEDS = ['low', 'medium', 'high'];

    /**
     * The 10-question assessment form. The keyword options come from the
     * stored keyword map, not a hard-coded list.
     */
    public function create(): View
    {
        return view('assessments/create', [
            'keywords' => Keyword::distinctKeywords(),
            'savingsBands' => self::SAVINGS_BANDS,
            'needs' => self::NEEDS,
        ]);
    }

    /**
     * Save the answers, run the stored rule engine, and build the checklist.
     */
    public function store(Request $request): RedirectResponse
    {
        // Invalid answers go back to the form with the messages, so the user
        // sees exactly which question needs fixing.
        $validator = Validator::make($request->all(), [
            'label' => ['nullable', 'string', 'max:100'],
            'age' => ['required', 'integer', 'min:45', 'max:70'],
            'savings_band' => ['required', 'string', 'in:'.implode(',', self::SAVINGS_BANDS)],
            'health_band' => ['required', 'integer', 'min:1', 'max:10'],
            'skill_keyword' => ['required', 'string', 'max:50'],
            'desired_work_keyword' => ['required', 'string', 'max:50'],
            'retirement_age' => ['required', 'integer', 'min:45', 'max:120'],
            'available_hours' => ['required', 'integer', 'min:0', 'max:40'],
            'income_need' => ['required', 'integer', 'min:0', 'max:100000'],
            'social_connection_need' => ['required', 'string', 'in:'.implode(',', self::NEEDS)],
            'risk_tolerance' => ['required', 'string', 'in:low,medium,high'],
        ], [
            'age.min' => 'The age must be between 45 and 70.',
            'age.max' => 'The age must be between 45 and 70.',
            'health_band.min' => 'The health band must be between 1 and 10.',
            'health_band.max' => 'The health band must be between 1 and 10.',
            'available_hours.min' => 'The available hours must be at least 0.',
            'available_hours.max' => 'The available hours must be at most 40.',
            'savings_band.in' => 'The savings band must be under $10k, $10k-$50k, or over $50k.',
            'social_connection_need.in' => 'The social connection need must be low, medium, or high.',
            'risk_tolerance.in' => 'The risk tolerance must be low, medium, or high.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('assessments.create')
                ->withErrors($validator)
                ->with('error', 'Please fix the highlighted answers and try again.');
        }

        $validated = $validator->validated();

        $keywords = Keyword::distinctKeywords();

        foreach (['skill_keyword', 'desired_work_keyword'] as $field) {
            $value = strtolower(trim($validated[$field]));

            if (! in_array($value, $keywords, true)) {
                return redirect()->route('assessments.create')
                    ->with('error', 'Unknown keyword "'.($validated[$field]).'". Pick one from the list (operations, consulting, digital, trades, teaching, caregiving, community, volunteering, travel, learning, part-time, freelance, micro-business).');
            }

            $validated[$field] = $value;
        }

        $assessment = Assessment::create($validated + [
            'user_id' => Auth::id(),
            'is_sample' => false,
        ]);

        $result = (new RuleEngine())->evaluate($assessment);
        Checklist::generateFor($assessment);

        return redirect()->route('plan.show', $assessment)
            ->with('status', 'Assessment saved. Your path is '.$result['path']->name.'.');
    }

    /**
     * Assessment history: every saved assessment for this user.
     */
    public function index(): View
    {
        return view('assessments/index', [
            'assessments' => Assessment::where('user_id', Auth::id())->latest('id')->get(),
        ]);
    }

    /**
     * Export the assessment, its path, checklist, and progress as JSON for
     * pilot reporting.
     */
    public function export(Assessment $assessment): JsonResponse
    {
        if ($assessment->user_id !== Auth::id()) {
            abort(403, 'That assessment belongs to someone else.');
        }

        $checklist = $assessment->checklist;

        return response()->json([
            'exported_at' => now()->toIso8601String(),
            'assessment' => [
                'id' => $assessment->id,
                'label' => $assessment->label,
                'age' => $assessment->age,
                'savings_band' => $assessment->savings_band,
                'health_band' => $assessment->health_band,
                'skill_keyword' => $assessment->skill_keyword,
                'desired_work_keyword' => $assessment->desired_work_keyword,
                'retirement_age' => $assessment->retirement_age,
                'available_hours' => $assessment->available_hours,
                'income_need' => $assessment->income_need,
                'social_connection_need' => $assessment->social_connection_need,
                'risk_tolerance' => $assessment->risk_tolerance,
            ],
            'path' => $assessment->path?->name,
            'matched_rule' => $assessment->matched_rule_label,
            'income_estimate_monthly' => $assessment->income_estimate,
            'income_note' => 'Estimate only. Not investment, legal, or medical advice.',
            'path_scores' => $assessment->scores->map(fn ($score) => [
                'path' => $score->path?->name,
                'score' => $score->score,
                'why' => $score->why,
            ])->all(),
            'checklist' => [
                'title' => $checklist?->title,
                'progress' => $checklist?->progress(),
                'items' => $checklist ? $checklist->items->map(fn ($item) => [
                    'category' => $item->category,
                    'title' => $item->title,
                    'due_day' => $item->due_day,
                    'status' => $item->status,
                    'notes' => $item->notes,
                    'completed_at' => $item->completed_at?->toIso8601String(),
                ])->all() : [],
            ],
        ]);
    }
}
