<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewQueueController extends Controller
{
    /**
     * Staff-only queue: paid review requests, the artifact each one is about,
     * and its status.
     */
    public function index(Request $request): RedirectResponse|View
    {
        if (! $this->isStaff($request)) {
            return redirect()->route('dashboard')
                ->with('error', 'The review queue is for the reviewer. Ask for a review from your Artifact page.');
        }

        return view('review-queue', [
            'reviews' => Review::queue(),
        ]);
    }

    public function accept(Request $request, Review $review): RedirectResponse
    {
        if (! $this->isStaff($request)) {
            return redirect()->route('dashboard')
                ->with('error', 'Only the reviewer can work the queue.');
        }

        $review->update(['status' => 'accepted']);

        return redirect()->route('review-queue')
            ->with('status', 'Review request accepted.');
    }

    public function complete(Request $request, Review $review): RedirectResponse
    {
        if (! $this->isStaff($request)) {
            return redirect()->route('dashboard')
                ->with('error', 'Only the reviewer can work the queue.');
        }

        $review->update(['status' => 'complete']);

        return redirect()->route('review-queue')
            ->with('status', 'Review marked complete.');
    }

    public function note(Request $request, Review $review): RedirectResponse
    {
        if (! $this->isStaff($request)) {
            return redirect()->route('dashboard')
                ->with('error', 'Only the reviewer can add notes.');
        }

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ]);

        ReviewNote::create([
            'review_id' => $review->id,
            'note' => trim($validated['note']),
        ]);

        $review->update(['notes' => trim($validated['note'])]);

        return redirect()->route('review-queue')
            ->with('status', 'Note added to the review.');
    }

    protected function isStaff(Request $request): bool
    {
        return $request->user()->isStaff();
    }
}
