<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use Illuminate\View\View;

/**
 * Client onboarding (PRD page "Client onboarding"): the invite link staff send
 * a client. It is public so a client can open it before signing in, and it
 * expires 7 days after it is created.
 */
class InviteController extends Controller
{
    public function show(string $token): View
    {
        $invite = Invite::where('token', $token)->first();

        if (! $invite) {
            return view('invites.show', [
                'invite' => null,
                'client' => null,
            ]);
        }

        return view('invites.show', [
            'invite' => $invite,
            'client' => $invite->client,
        ]);
    }
}
