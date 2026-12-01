<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\PlanAccess;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * The user's income experiment and its review status.
     */
    public function index(): View
    {
        return view('review', [
            'reviews' => Review::where('user_id', Auth::id())->latest('id')->get(),
            'paid' => PlanAccess::isPaid(Auth::id()),
        ]);
    }

    /**
     * Submit the first income experiment for human review — paid plans only.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! PlanAccess::isPaid(Auth::id())) {
            return redirect()->route('billing')
                ->with('error', 'Human review of your first income experiment is part of the $99 full plan or the $29/mo check-in. Unlock it at Billing.');
        }

        $validated = $request->validate([
            'experiment_text' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        $assessment = Assessment::forUser(Auth::id());

        if (! $assessment) {
            return redirect()->route('assessments.create')
                ->with('error', 'Finish the assessment first — the review is tied to your saved plan.');
        }

        Review::create([
            'assessment_id' => $assessment->id,
            'user_id' => Auth::id(),
            'experiment_text' => $validated['experiment_text'],
            'status' => 'pending',
        ]);

        return redirect()->route('reviews')
            ->with('status', 'Income experiment submitted. D’Vaughn will review it and leave notes here.');
    }
}
