<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Quarterly review requests. Anyone signed in can request a review; the
     * project owner/admin adds the owner note, and the fisherman sees it in the
     * season logbook.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $reviews = $user->isAdmin()
            ? Review::latest('requested_at')->get()
            : Review::where('user_id', $user->id)->latest('requested_at')->get();

        return view('reviews', [
            'reviews' => $reviews,
            'isPaid' => $user->isPaid(),
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $review = Review::create([
            'user_id' => $request->user()->id,
            'requested_at' => now(),
            'status' => 'open',
        ]);

        return redirect()->route('reviews.index')
            ->with('status', "Quarterly review requested (reference #{$review->id}). The co-op owner will add notes.");
    }

    /**
     * Project owner/admin note on a review request.
     */
    public function note(Request $request): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Only the project owner/admin can add review notes.');
        }

        $validated = $request->validate([
            'review_id' => ['required', 'integer'],
            'owner_note' => ['required', 'string', 'max:2000'],
            'status' => ['nullable', 'string', 'in:open,completed'],
        ]);

        $review = Review::find($validated['review_id']);

        if (! $review) {
            return redirect()->route('reviews.index')->with('error', 'That review request does not exist.');
        }

        $review->update([
            'owner_note' => $validated['owner_note'],
            'status' => $validated['status'] ?? 'completed',
            'reviewed_at' => now(),
        ]);

        return redirect()->route('reviews.index')
            ->with('status', 'Review note saved for request #'.$review->id.'.');
    }
}
