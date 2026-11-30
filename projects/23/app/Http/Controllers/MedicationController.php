<?php

namespace App\Http\Controllers;

use App\Models\Medication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicationController extends Controller
{
    public function index(Request $request): View
    {
        $workspace = $request->user()->ensureWorkspace();

        return view('medications.index', [
            'workspace' => $workspace,
            'medications' => $workspace->medications()->orderBy('refill_due_date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspace = $request->user()->ensureWorkspace();

        $validated = $request->validate([
            'medication_name' => ['required', 'string', 'max:255'],
            'dose' => ['nullable', 'string', 'max:120'],
            'frequency' => ['nullable', 'string', 'max:120'],
            'refill_due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['workspace_id'] = $workspace->id;

        Medication::create($validated);

        return redirect()->route('medications')->with('status', 'Medication added.');
    }

    public function markDone(Request $request, Medication $medication): RedirectResponse
    {
        $this->owned($request, $medication);

        $medication->update(['status' => 'done']);

        return redirect()->route('medications')->with('status', 'Refill marked done.');
    }

    public function destroy(Request $request, Medication $medication): RedirectResponse
    {
        $this->owned($request, $medication);

        $medication->delete();

        return redirect()->route('medications')->with('status', 'Medication removed.');
    }

    private function owned(Request $request, Medication $medication): void
    {
        $workspace = $request->user()->ensureWorkspace();

        if ($medication->workspace_id !== $workspace->id) {
            abort(404);
        }
    }
}
