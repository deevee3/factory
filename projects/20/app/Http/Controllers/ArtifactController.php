<?php

namespace App\Http\Controllers;

use App\Models\LearningArtifact;
use App\Models\LearningReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArtifactController extends Controller
{
    /**
     * Artifact review page: the submission, its review status, and any
     * reviewer feedback. The learner always sees their own submission;
     * reviewers see it from the queue.
     */
    public function show(Request $request, LearningArtifact $artifact): View
    {
        $user = $request->user();
        $sprint = $artifact->sprint;

        if ($sprint->user_id !== $user->id && ! $user->isReviewer()) {
            abort(403, 'This artifact belongs to another learner.');
        }

        return view('artifacts/show', [
            'artifact' => $artifact,
            'sprint' => $sprint,
            'reviews' => $artifact->reviews,
            'canReview' => $user->isReviewer(),
        ]);
    }

    /**
     * Reviewer saves feedback and the next-sprint recommendation.
     * Free learners can submit artifacts but cannot receive reviews.
     */
    public function review(Request $request, LearningArtifact $artifact): RedirectResponse
    {
        $reviewer = $request->user();

        if (! $reviewer->isReviewer()) {
            return redirect()->route('artifacts.show', $artifact)
                ->with('error', 'Only staff reviewers can save a review.');
        }

        $validated = $request->validate([
            'feedback' => ['required', 'string', 'max:5000'],
            'next_sprint_goal' => ['required', 'string', 'max:255'],
        ]);

        $sprint = $artifact->sprint;

        if (! $sprint->owner->paidAccess()) {
            return redirect()->route('artifacts.show', $artifact)
                ->with('error', 'This learner is on the free plan. Human review is unlocked by the Sprint Pass or the Sprint Membership.');
        }

        LearningReview::create([
            'artifact_id' => $artifact->id,
            'reviewer_id' => $reviewer->id,
            'feedback' => $validated['feedback'],
            'next_sprint_goal' => $validated['next_sprint_goal'],
        ]);

        $artifact->review_status = 'reviewed';
        $artifact->save();

        $sprint->status = 'reviewed';
        $sprint->syncState();

        return redirect()->route('artifacts.show', $artifact)
            ->with('status', 'Review saved. The learner sees your feedback and the next sprint goal.');
    }
}
