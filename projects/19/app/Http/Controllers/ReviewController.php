<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\Incident;
use App\Models\Review;
use App\Models\Reviewer;
use App\Services\RuleMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(protected RuleMatcher $rules)
    {
    }

    /**
     * Review queue: the deliverables assigned to this reviewer (or, for the
     * factory admin, every deliverable still waiting for a human).
     */
    public function index(): View
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            $deliverables = Deliverable::where('status', '!=', 'signed_off')
                ->orderBy('deadline')
                ->get();
        } else {
            $reviewer = $user->reviewer;

            $deliverables = Deliverable::where('assigned_reviewer_id', $reviewer->id)
                ->orderBy('deadline')
                ->get();
        }

        return view('queue', [
            'deliverables' => $deliverables,
            'reviewer' => $user->reviewer,
            'openIncidents' => Incident::whereIn('deliverable_id', $deliverables->pluck('id'))
                ->where('status', 'open')
                ->orderBy('created_at', 'desc')
                ->get(),
        ]);
    }

    /**
     * Mark a deliverable reviewed and record the reviewer's notes.
     */
    public function markReviewed(Request $request, Deliverable $deliverable): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:5000'],
        ]);

        $reviewer = $this->assignedReviewer($deliverable);

        if (! $reviewer) {
            return redirect()->route('queue')
                ->with('error', 'This deliverable is not in your queue. A paying user\'s deliverable must be assigned to a reviewer first.');
        }

        Review::updateOrCreate(
            ['deliverable_id' => $deliverable->id, 'reviewer_id' => $reviewer->id],
            ['status' => 'reviewed', 'notes' => $validated['notes']]
        );

        $deliverable->update(['status' => 'reviewed']);
        $deliverable->assignments()->where('reviewer_id', $reviewer->id)->update(['status' => 'reviewed']);
        $deliverable->recordEvent('reviewed', Auth::id(), $reviewer->name.' added review notes');

        return redirect()->route('deliverables.show', $deliverable)
            ->with('status', 'Review recorded. Sign off to put your name on it.');
    }

    /**
     * Sign off: the named human takes the liability statement as their own.
     */
    public function signOff(Request $request, Deliverable $deliverable): RedirectResponse
    {
        $validated = $request->validate([
            'liability_statement' => ['required', 'string', 'max:1000'],
        ]);

        if (! $deliverable->isPaid()) {
            return redirect()->route('deliverables.show', $deliverable)
                ->with('error', 'Sign-off is only available for a paid deliverable. This one is '.$deliverable->paid_status.'.');
        }

        $reviewer = $this->assignedReviewer($deliverable);

        if (! $reviewer) {
            return redirect()->route('queue')
                ->with('error', 'This deliverable is not in your queue, so no human sign-off is possible yet.');
        }

        Review::updateOrCreate(
            ['deliverable_id' => $deliverable->id, 'reviewer_id' => $reviewer->id],
            [
                'status' => 'signed_off',
                'liability_statement' => $validated['liability_statement'],
                'signed_at' => now(),
            ]
        );

        $deliverable->update(['status' => 'signed_off']);
        $deliverable->assignments()->where('reviewer_id', $reviewer->id)->update(['status' => 'signed_off']);
        $deliverable->recordEvent('signed_off', Auth::id(), $reviewer->name.' signed off: '.$validated['liability_statement']);

        return redirect()->route('deliverables.show', $deliverable)
            ->with('status', $reviewer->name.' is now on the hook for this deliverable.');
    }

    /**
     * The active reviewer assigned to this deliverable, if the signed-in user
     * is that reviewer (the admin can act through the queue too).
     */
    protected function assignedReviewer(Deliverable $deliverable): ?Reviewer
    {
        $user = Auth::user();
        $reviewer = $user->reviewer;

        if ($reviewer && $reviewer->active && $deliverable->assigned_reviewer_id === $reviewer->id) {
            return $reviewer;
        }

        return null;
    }
}
