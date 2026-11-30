<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SummaryController extends Controller
{
    /**
     * The copyable plain-text care summary. Paid plans get the full export
     * (medications, appointments, notes); free plans get the short version.
     */
    public function index(): View
    {
        $user = Auth::user();
        $workspace = $user->ensureWorkspace();

        return view('summary', [
            'workspace' => $workspace,
            'summary' => $workspace->summary($user->isPaid()),
            'isPaid' => $user->isPaid(),
        ]);
    }
}
