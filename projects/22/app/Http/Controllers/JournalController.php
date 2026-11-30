<?php

namespace App\Http\Controllers;

use App\Models\UserAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class JournalController extends Controller
{
    /**
     * Every completed action for the signed-in user, with its proof.
     */
    public function index(): View
    {
        return view('journal', [
            'user' => request()->user(),
            'entries' => UserAction::where('user_id', request()->user()->id)
                ->where('status', 'completed')
                ->orderBy('completed_at', 'desc')
                ->get(),
        ]);
    }

    /**
     * Save a note, a timestamp, or an uploaded photo as proof for a
     * completed action. The photo lands in the app's local storage and
     * only its path is written to the shared database.
     */
    public function addProof(Request $request, UserAction $userAction): RedirectResponse
    {
        $this->authorizeOwner($request, $userAction);

        $validated = $request->validate([
            'proof_note' => ['nullable', 'string', 'max:1000'],
            'proof_photo' => ['nullable', 'file', 'image', 'max:4096'],
        ]);

        $data = [
            'status' => 'completed',
            'timestamp' => now(),
        ];

        if (($validated['proof_note'] ?? '') !== '') {
            $data['proof_note'] = $validated['proof_note'];
            $data['proof_type'] = 'note';
        }

        if ($request->hasFile('proof_photo')) {
            $data['proof_photo_path'] = $request->file('proof_photo')->store('proofs');
            $data['proof_type'] = 'photo';
        }

        if (! $userAction->completed_at) {
            $data['completed_at'] = now();
        }

        $userAction->update($data);

        return redirect()->route('journal')
            ->with('status', 'Proof saved.');
    }

    /**
     * Serve a proof photo. Only the user who recorded it can read it.
     */
    public function photo(Request $request, UserAction $userAction)
    {
        $this->authorizeOwner($request, $userAction);

        if (! $userAction->proof_photo_path || ! Storage::disk('local')->exists($userAction->proof_photo_path)) {
            abort(404, 'No proof photo for this action.');
        }

        return response()->file(Storage::disk('local')->path($userAction->proof_photo_path));
    }

    private function authorizeOwner(Request $request, UserAction $userAction): void
    {
        if ($userAction->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
