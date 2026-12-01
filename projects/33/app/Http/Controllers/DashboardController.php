<?php

namespace App\Http\Controllers;

use App\Models\Calculation;
use App\Models\ReviewSlot;
use App\Models\Tool;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The user's workspace: ranked tools, saved calculations, the unlocked
     * template pack, and the rate review status.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('dashboard', [
            'user' => $user,
            'tools' => Tool::ranked(),
            'calculations' => Calculation::where('user_id', $user->id)
                ->orderBy('id', 'desc')
                ->get(),
            'templateOrder' => $user->paidOrder('template_pack'),
            'review' => $user->activeReview(),
            'openSlots' => ReviewSlot::open()->count(),
        ]);
    }
}
