<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\AuditEvent;
use App\Models\PlanGrant;
use App\Models\PilotStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PilotController extends Controller
{
    /**
     * Pilot status for this audit: has the buyer signed, and has the audit
     * been paid for? Only the audit owner sees it.
     */
    public function show(Request $request, Audit $audit): View
    {
        $this->ownedAudit($request, $audit);

        return view('audits.pilot', [
            'audit' => $audit,
            'pilot' => PilotStatus::firstOrCreate(
                ['audit_id' => $audit->id],
                ['buyer_name' => 'Clarity Assistant', 'status' => 'pending', 'paid_amount' => null, 'paid_at' => null]
            ),
            'plan' => $request->user()->plan(),
        ]);
    }

    /**
     * Record the pilot. Marking it paid grants Audit Pilot access, which is
     * what unlocks custom rules and CSV export.
     */
    public function record(Request $request, Audit $audit): RedirectResponse
    {
        $this->ownedAudit($request, $audit);

        $validated = $request->validate([
            'buyer_name' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:pending,signed,paid'],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $pilot = PilotStatus::firstOrCreate(
            ['audit_id' => $audit->id],
            ['buyer_name' => 'Clarity Assistant', 'status' => 'pending', 'paid_amount' => null, 'paid_at' => null]
        );

        if ($validated['status'] === 'paid' && ! $pilot->paid_at) {
            $validated['paid_at'] = now();
        }

        $pilot->update($validated);

        if ($validated['status'] === 'paid') {
            PlanGrant::grant($request->user()->id, 'pilot');

            AuditEvent::create([
                'audit_id' => $audit->id,
                'event_type' => 'plan_granted',
                'payload' => ['text' => 'Pilot marked paid by '. $pilot->buyer_name .' — Audit Pilot access granted.'],
            ]);
        }

        AuditEvent::create([
            'audit_id' => $audit->id,
            'event_type' => 'pilot_updated',
            'payload' => ['text' => 'Pilot status set to "'. $pilot->status .'" for '. $pilot->buyer_name .'.'],
        ]);

        return redirect()->route('audits.pilot', $audit)
            ->with('status', 'Pilot status recorded: '.$pilot->status.'.');
    }

    protected function ownedAudit(Request $request, Audit $audit): void
    {
        if ($audit->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
