<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * The user's review request: the artifact, its status, and the schedule
     * request.
     */
    public function show(Request $request, Review $review): View
    {
        if ($review->user_id !== $request->user()->id) {
            abort(404, 'That review request is not yours.');
        }

        return view('reviews/show', [
            'review' => $review,
        ]);
    }

    /**
     * Schedule request: only a review backed by a paid review order can be
     * scheduled; otherwise the user is sent to Billing.
     */
    public function schedule(Request $request, Review $review): RedirectResponse
    {
        if ($review->user_id !== $request->user()->id) {
            abort(404, 'That review request is not yours.');
        }

        if (! $request->user()->hasPaidPlan('review')) {
            return redirect()->route('billing')
                ->with('error', 'Scheduling a review needs a paid review order. Buy the $126 one-hour review first.');
        }

        $validated = $request->validate([
            'requested_at' => ['required', 'date'],
        ]);

        $review->update(['scheduled_at' => $validated['requested_at']]);

        return redirect()->route('reviews.show', $review)
            ->with('status', 'Review scheduled for '.$review->fresh()->scheduled_at->format('Y-m-d').'.');
    }
}
