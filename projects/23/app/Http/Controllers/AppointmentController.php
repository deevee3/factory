<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $workspace = $request->user()->ensureWorkspace();

        return view('appointments.index', [
            'workspace' => $workspace,
            'appointments' => $workspace->appointments()->orderBy('date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspace = $request->user()->ensureWorkspace();

        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date'],
            'time' => ['nullable', 'string', 'max:10'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['workspace_id'] = $workspace->id;

        Appointment::create($validated);

        return redirect()->route('appointments')->with('status', 'Appointment added.');
    }

    public function markDone(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->owned($request, $appointment);

        $appointment->update(['status' => 'done']);

        return redirect()->route('appointments')->with('status', 'Appointment marked done.');
    }

    public function destroy(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->owned($request, $appointment);

        $appointment->delete();

        return redirect()->route('appointments')->with('status', 'Appointment removed.');
    }

    private function owned(Request $request, Appointment $appointment): void
    {
        $workspace = $request->user()->ensureWorkspace();

        if ($appointment->workspace_id !== $workspace->id) {
            abort(404);
        }
    }
}
