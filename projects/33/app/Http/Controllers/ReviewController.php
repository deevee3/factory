<?php

namespace App\Http\Controllers;

use App\Models\ReviewSlot;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * The rate review page: open slots from toolrank_review_slots, the user's
     * current booking if they have one, and the $126 pay button.
     */
    public function index(StripeBilling $billing): View
    {
        $user = Auth::user();

        return view('review', [
            'user' => $user,
            'slots' => ReviewSlot::open(),
            'review' => $user->activeReview(),
            'configured' => $billing->isConfigured(),
        ]);
    }

    /**
     * Select a slot and pay $126 through Stripe Checkout. The booking row is
     * created by the webhook when the payment is paid.
     */
    public function book(Request $request, StripeBilling $billing): RedirectResponse
    {
        $validated = $request->validate([
            'slot_id' => ['required', 'integer'],
        ]);

        $slot = ReviewSlot::find($validated['slot_id']);

        if (! $slot || $slot->status !== ReviewSlot::STATUS_OPEN) {
            return redirect()->route('review')
                ->with('error', 'That review slot is no longer open. Pick another one.');
        }

        $result = $billing->startCheckout($request->user(), 'rate_review', $slot);

        if ($result['error']) {
            return redirect()->route('review')
                ->with('error', $result['error']);
        }

        return $result['redirect'];
    }
}
