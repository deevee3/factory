<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\Incident;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: this user's deliverables, their account status, the
     * billing status, and the incidents they have opened.
     */
    public function index(): View
    {
        $user = Auth::user();
        $deliverables = Deliverable::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Failed payments are the ones the dashboard offers a retry for.
        $failedPayments = Payment::whereIn('deliverable_id', $deliverables->pluck('id'))
            ->where('status', 'failed')
            ->get();

        return view('dashboard', [
            'user' => $user,
            'profile' => $user->ensureProfile(),
            'deliverables' => $deliverables,
            'incidents' => Incident::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get(),
            'failedPayments' => $failedPayments,
            'subscription' => $user->subscription('default'),
        ]);
    }
}
