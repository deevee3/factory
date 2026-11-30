<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\Reviewer;
use App\Models\ReviewerAvailability;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewerController extends Controller
{
    /**
     * Reviewer onboarding: the factory admin provisions the named humans who
     * take the blame, assigns deliverables, and deactivates reviewers.
     */
    public function index(): View
    {
        return view('reviewers/index', [
            'reviewers' => Reviewer::orderBy('created_at')->get(),
            'unassigned' => Deliverable::whereNull('assigned_reviewer_id')
                ->where('paid_status', 'paid')
                ->orderBy('deadline')
                ->get(),
        ]);
    }

    /**
     * Add a reviewer. If the reviewer is a WorkOS user in this app, their
     * profile role becomes 'reviewer' so the queue is reachable.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'active' => ['nullable', 'boolean'],
            'max_deliverables' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        // The named human has to be able to sign in and take accountability,
        // so onboarding creates the local account when it does not exist yet.
        $user = User::firstOrCreate(['email' => $validated['email']], ['name' => $validated['name']]);

        $reviewer = Reviewer::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'role' => $validated['role'],
            'email' => $validated['email'],
            'active' => $request->has('active') ? $request->boolean('active') : true,
        ]);

        ReviewerAvailability::create([
            'reviewer_id' => $reviewer->id,
            'max_deliverables' => $validated['max_deliverables'] ?? 3,
            'active_hours' => $request->input('active_hours', 'Mon-Fri 09:00-17:00'),
        ]);

        if ($user->role() !== 'admin') {
            $user->ensureProfile()->update(['role' => 'reviewer']);
        }

        return redirect()->route('reviewers.index')
            ->with('status', $reviewer->name.' is now on the hook list.');
    }

    /**
     * A reviewer profile: availability and sign-off history.
     */
    public function show(Reviewer $reviewer): View
    {
        return view('reviewers/show', [
            'reviewer' => $reviewer,
            'availability' => $reviewer->availability,
            'queue' => $reviewer->queue(),
            'history' => $reviewer->signOffHistory(),
        ]);
    }

    /**
     * Update a reviewer's capacity and hours.
     */
    public function updateAvailability(Request $request, Reviewer $reviewer): RedirectResponse
    {
        $validated = $request->validate([
            'max_deliverables' => ['required', 'integer', 'min:1', 'max:50'],
            'active_hours' => ['nullable', 'string', 'max:255'],
        ]);

        ReviewerAvailability::updateOrCreate(
            ['reviewer_id' => $reviewer->id],
            [
                'max_deliverables' => $validated['max_deliverables'],
                'active_hours' => $validated['active_hours'] ?? 'Mon-Fri 09:00-17:00',
            ]
        );

        return redirect()->route('reviewers.show', $reviewer)
            ->with('status', 'Availability updated for '.$reviewer->name.'.');
    }

    /**
     * Deactivate a reviewer: they drop out of the queue.
     */
    public function deactivate(Reviewer $reviewer): RedirectResponse
    {
        $reviewer->update(['active' => false]);

        return redirect()->route('reviewers.index')
            ->with('status', $reviewer->name.' is deactivated and no longer in the queue.');
    }

    /**
     * Reactivate a reviewer.
     */
    public function activate(Reviewer $reviewer): RedirectResponse
    {
        $reviewer->update(['active' => true]);

        return redirect()->route('reviewers.index')
            ->with('status', $reviewer->name.' is active again.');
    }

    /**
     * Assign a paid deliverable to an active reviewer, opening the queue entry.
     */
    public function assign(Request $request, Deliverable $deliverable): RedirectResponse
    {
        $validated = $request->validate(['reviewer_id' => ['required', 'integer']]);

        $reviewer = Reviewer::find($validated['reviewer_id']);

        if (! $reviewer || ! $reviewer->active) {
            return redirect()->route('reviewers.index')
                ->with('error', 'That reviewer does not exist or is deactivated, so the deliverable stays unassigned.');
        }

        if (! $deliverable->isPaid()) {
            return redirect()->route('deliverables.show', $deliverable)
                ->with('error', 'Only a paid deliverable can be assigned to a reviewer.');
        }

        $deliverable->update([
            'assigned_reviewer_id' => $reviewer->id,
            'status' => $deliverable->status === 'draft' ? 'awaiting_review' : $deliverable->status,
        ]);

        \App\Models\ReviewerAssignment::create([
            'deliverable_id' => $deliverable->id,
            'reviewer_id' => $reviewer->id,
            'status' => 'pending',
            'assigned_at' => now(),
        ]);

        $deliverable->recordEvent('reviewer_assigned', Auth::id(), $reviewer->name.' assigned');

        return redirect()->route('deliverables.show', $deliverable)
            ->with('status', $reviewer->name.' now owns this review.');
    }
}
