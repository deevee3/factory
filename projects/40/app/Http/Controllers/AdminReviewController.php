<?php

namespace App\Http\Controllers;

use App\Models\Summary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    /**
     * Den staff see the monthly summaries waiting for review.
     */
    public function index(Request $request): View
    {
        $this->authorizeStaff($request);

        return view('admin-reviews', [
            'summaries' => Summary::where('type', 'monthly')
                ->orderBy('week_start', 'desc')
                ->get(),
        ]);
    }

    /**
     * Save the edited plain-text summary and mark it reviewed.
     */
    public function review(Request $request, Summary $summary): RedirectResponse
    {
        $this->authorizeStaff($request);

        $validated = $request->validate([
            'summary_text' => ['required', 'string', 'max:5000'],
        ]);

        $summary->update([
            'summary_text' => $validated['summary_text'],
            'review_status' => 'reviewed',
            'reviewed_by' => $request->user()->email,
            'reviewed_at' => Carbon::now(),
        ]);

        return redirect()->route('admin.reviews')
            ->with('status', 'Monthly summary reviewed and saved.');
    }

    private function authorizeStaff(Request $request): void
    {
        abort_if(! $request->user()->isStaff(), 403, 'Only Den staff can review monthly summaries.');
    }
}
