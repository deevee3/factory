<?php

namespace App\Http\Controllers;

use App\Models\Rsvp;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RsvpController extends Controller
{
    /**
     * My RSVPs page: place, status, bring-a-friend flag, cancel button.
     */
    public function index(): View
    {
        $rsvps = request()->user()->rsvps()->with('place')->get();

        return view('rsvps.index', ['rsvps' => $rsvps]);
    }

    public function cancel(Rsvp $rsvp): RedirectResponse
    {
        if ($rsvp->user_id !== request()->user()->id) {
            return redirect()->route('rsvps.index')
                ->with('error', 'That RSVP is not yours.');
        }

        $rsvp->update(['status' => 'cancelled']);

        return redirect()->route('rsvps.index')
            ->with('status', 'RSVP cancelled for '.$rsvp->place->name.'.');
    }
}
