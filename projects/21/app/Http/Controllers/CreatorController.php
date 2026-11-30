<?php

namespace App\Http\Controllers;

use App\Models\Artifact;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Creator dashboard: the artifacts this account filed, with edit, delete and
 * "view orders" for each one.
 */
class CreatorController extends Controller
{
    public function dashboard(): View
    {
        $user = Auth::user();

        return view('creator.dashboard', [
            'user' => $user,
            'creator' => $user->creators()->first(),
            'artifacts' => $user->artifacts()->with(['scores', 'signals'])->orderByDesc('created_at')->get(),
        ]);
    }

    public function orders(Artifact $artifact): View
    {
        if ($artifact->ownerUserId() !== Auth::id()) {
            abort(403, 'Only the creator of this artifact can see its orders.');
        }

        return view('creator.orders', [
            'artifact' => $artifact,
            'orders' => $artifact->orders()->orderByDesc('created_at')->get(),
        ]);
    }
}
