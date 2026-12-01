<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Review;
use App\Models\ReviewNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff-only review queue: D'Vaughn sees submitted income experiments,
 * writes notes, and marks a review complete.
 */
class AdminController extends Controller
{
    public function index(): View
    {
        return view('admin/queue', [
            'pending' => Review::where('status', 'pending')->latest('id')->get(),
            'reviewed' => Review::where('status', 'reviewed')->latest('reviewed_at')->get(),
            'staff' => AppSetting::staffEmails(),
        ]);
    }

    public function addNote(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        ReviewNote::create(['review_id' => $review->id, 'note' => $validated['note']]);

        return redirect()->route('admin.queue')
            ->with('status', 'Note saved for review #'.$review->id.'.');
    }

    public function complete(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['note'] ?? '') {
            ReviewNote::create(['review_id' => $review->id, 'note' => $validated['note']]);
        }

        $review->update([
            'status' => 'reviewed',
            'admin_notes' => $review->notes()->orderBy('created_at')->pluck('note')->join(' | '),
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.queue')
            ->with('status', 'Review #'.$review->id.' marked complete.');
    }
}
