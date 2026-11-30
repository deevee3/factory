<?php

namespace App\Http\Controllers;

use App\Models\Draw;
use App\Models\SavedItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: recent draws, saved count, plan status, and the
     * prompt box that runs the draw engine.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $settings = $user->syncPlan();

        return view('dashboard', [
            'user' => $user,
            'settings' => $settings,
            'subscription' => $user->subscription('default'),
            'prompt' => (string) $request->session()->get('prompt', ''),
            'recentDraws' => Draw::where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'savedCount' => SavedItem::where('user_id', $user->id)->count(),
        ]);
    }
}
