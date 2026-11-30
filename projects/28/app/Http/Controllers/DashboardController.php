<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: this buyer's licenses, pilot status, downloads, and
     * the next action they can take.
     */
    public function index(): View
    {
        $user = request()->user();

        return view('dashboard', [
            'user' => $user,
            'licenses' => $user->licenses()->with('product', 'downloads')->latest('issued_at')->get(),
            'pilotSignups' => $user->pilotSignups,
            'orders' => $user->orders,
            'starterPack' => Product::published()->where('kind', 'starter_pack')->first(),
            'pilot' => Product::published()->where('kind', 'pilot')->first(),
            'ctaLabel' => Rule::value('cta', config('ownpack.cta_label')),
            'pilotCtaLabel' => Rule::value('pilot_cta', config('ownpack.pilot_cta_label')),
        ]);
    }
}
