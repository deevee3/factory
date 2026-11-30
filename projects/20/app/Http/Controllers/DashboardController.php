<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: the active sprint, its progress, the next action,
     * and the billing status.
     */
    public function index(): View
    {
        $user = Auth::user();

        try {
            $active = $user->activeSprint();
            $history = $user->sprints()->latest('created_at')->take(10)->get();
            $dbError = null;
        } catch (QueryException $e) {
            $active = null;
            $history = [];
            $dbError = 'The shared database is not reachable right now. Run php artisan factory:db-status to check the connection.';
        }

        return view('dashboard', [
            'user' => $user,
            'active' => $active,
            'history' => $history,
            'billing' => $user->billingRecords()->latest()->get(),
            'dbError' => $dbError,
        ]);
    }
}
