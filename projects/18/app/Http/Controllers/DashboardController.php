<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\DatabaseStatus;
use App\Services\StripeBilling;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: the rooms this user hosts or joined, the five most recent
     * posts across those rooms, the join form, and the create-room action for
     * subscribed hosts.
     */
    public function index(Request $request, StripeBilling $billing, DatabaseStatus $db): View
    {
        $user = $request->user();

        if (! $db->reachable()) {
            $request->session()->flash('error', 'The shared database is not reachable right now. Quiet Den is still running, but room data cannot be read — check the DB_* settings in .env.');

            return view('dashboard', [
                'user' => $user,
                'rooms' => collect(),
                'recentPosts' => collect(),
                'subscription' => null,
                'canCreateRoom' => false,
            ]);
        }

        $rooms = $user->rooms()->get();

        return view('dashboard', [
            'user' => $user,
            'rooms' => $rooms,
            'recentPosts' => Post::whereIn('room_id', $rooms->pluck('id'))
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get(),
            'subscription' => $user->subscription('default'),
            'canCreateRoom' => $billing->isPaidHost($user),
        ]);
    }
}
