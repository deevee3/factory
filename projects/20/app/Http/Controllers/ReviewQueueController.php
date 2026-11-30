<?php

namespace App\Http\Controllers;

use App\Models\LearningArtifact;
use App\Models\LearningReview;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewQueueController extends Controller
{
    /**
     * Staff reviewer queue: paid artifacts waiting for feedback,
     * plus the most recent reviews for context.
     */
    public function index(Request $request): View
    {
        $reviewer = $request->user();

        if (! $reviewer->isReviewer()) {
            return view('reviews/queue', [
                'pending' => [],
                'recent' => [],
                'notReviewer' => true,
            ]);
        }

        $pending = LearningArtifact::where('review_status', 'submitted')
            ->with('sprint.owner')
            ->get()
            ->filter(fn (LearningArtifact $artifact) => $artifact->sprint->owner->paidAccess())
            ->values();

        $recent = LearningReview::with('artifact.sprint.owner', 'reviewer')
            ->latest()
            ->take(10)
            ->get();

        return view('reviews/queue', [
            'pending' => $pending,
            'recent' => $recent,
            'notReviewer' => false,
        ]);
    }
}
