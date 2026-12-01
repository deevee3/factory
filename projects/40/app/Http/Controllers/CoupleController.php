<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CoupleController extends Controller
{
    /**
     * The couple profile: Partner A, Partner B, timezone, reminder time.
     */
    public function show(Request $request): View
    {
        return view('couple', [
            'couple' => $request->user()->couple,
        ]);
    }

    /**
     * Save the profile. Creates it on first use, updates it afterwards —
     * tether_couples.user_id is unique, so one couple per account.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'partner_a_name' => ['required', 'string', 'max:120'],
            'partner_b_name' => ['required', 'string', 'max:120'],
            'timezone' => ['required', 'string', 'max:60'],
            'reminder_time' => ['required', 'date_format:H:i'],
        ]);

        $couple = $request->user()->couple()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated,
        );

        return redirect()->route('dashboard')
            ->with('status', 'Couple profile saved for '.$couple->partner_a_name.' and '.$couple->partner_b_name.'.');
    }
}
