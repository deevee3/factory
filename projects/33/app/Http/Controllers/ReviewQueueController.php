<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReviewQueueController extends Controller
{
    /**
     * Admin scheduling: every paid booking, its status, and the notes.
     */
    public function index(): View
    {
        $this->requireAdmin();

        return view('review/queue', [
            'reviews' => Review::queue(),
        ]);
    }

    /**
     * Update a booking's status (pending / scheduled / completed / cancelled)
     * and its notes. The slot is freed when a booking is cancelled.
     */
    public function updateStatus(Request $request, int $review): RedirectResponse
    {
        $this->requireAdmin();

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', Review::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $model = Review::findOrFail($review);

        $model->update([
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? $model->notes,
            'scheduled_at' => $validated['status'] === Review::STATUS_SCHEDULED
                ? ($model->scheduled_at ?? now())
                : $model->scheduled_at,
            'completed_at' => $validated['status'] === Review::STATUS_COMPLETED
                ? ($model->completed_at ?? now())
                : $model->completed_at,
        ]);

        if ($validated['status'] === Review::STATUS_CANCELLED) {
            ReviewSlot::find($model->slot_id)?->update(['status' => ReviewSlot::STATUS_OPEN]);
        }

        return redirect()->route('review.queue')
            ->with('status', 'Review #'.$model->id.' is now '.$model->status.'.');
    }

    /**
     * Only the WorkOS user whose email matches ADMIN_EMAIL can work the queue.
     */
    private function requireAdmin(): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'The review queue is for the admin account (ADMIN_EMAIL).');
        }
    }
}
