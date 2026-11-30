<?php

namespace App\Http\Controllers;

use App\Models\OrgResource;
use App\Models\PilotLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Org profile (PRD page "Org profile"): staff manage org contact details,
 * pilot limits, and the resource links clients see.
 */
class OrgController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('dashboard')->with('error', 'Only org staff can open the org profile.');
        }

        $org = $user->org;

        if (! $org) {
            return redirect()->route('login')->with('error', 'Your account is not attached to an organization yet.');
        }

        return view('org.show', [
            'org' => $org,
            'limit' => $org->pilotLimit,
            'resources' => OrgResource::where('org_id', $org->id)->orderBy('title')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('dashboard')->with('error', 'Only org staff can update the org profile.');
        }

        $org = $user->org;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email'],
            'max_clients' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $org->update([
            'name' => $validated['name'],
            'contact_email' => $validated['contact_email'],
        ]);

        // A paid org is unlimited, so the pilot limit only matters for pilots.
        if (! $org->isPaid() && $validated['max_clients'] !== null) {
            $limit = $org->pilotLimit ?? PilotLimit::create(['org_id' => $org->id]);

            $limit->update([
                'max_clients' => $validated['max_clients'],
                'paid_status' => 'pilot',
            ]);
        }

        return redirect()->route('org.show')->with('status', 'Org profile saved.');
    }
}
