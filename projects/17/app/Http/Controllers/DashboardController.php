<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: this user's audits, their plan, and the most recent
     * events from their audits.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $audits = $user->audits()->latest()->get();

        $trail = collect($audits)
            ->flatMap(fn (Audit $audit) => $audit->trail())
            ->sortByDesc('at')
            ->take(10)
            ->all();

        return view('dashboard', [
            'user' => $user,
            'audits' => $audits,
            'trail' => $trail,
            'plan' => $user->plan(),
            'canCreateAudit' => $user->canCreateAudit(),
        ]);
    }
}
