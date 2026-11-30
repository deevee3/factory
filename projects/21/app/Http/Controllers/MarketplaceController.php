<?php

namespace App\Http\Controllers;

use App\Models\Artifact;
use App\Models\Rule;
use App\Models\Score;
use App\Services\HumanProofScore;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The public marketplace: every listed artifact with its creator, price,
 * stored score and badge, filterable by badge and price. Visitors browse
 * without an account; buying and submitting need one.
 */
class MarketplaceController extends Controller
{
    public function index(Request $request): View
    {
        $badge = $request->query('badge');
        $maxPrice = $request->query('max_price');

        $query = Artifact::with(['creator', 'signals', 'scores'])
            ->where('status', Artifact::STATUS_LISTED);

        if ($maxPrice !== null && $maxPrice !== '') {
            $query->where('price_cents', '<=', (int) round((float) $maxPrice * 100));
        }

        if ($badge !== null && $badge !== '') {
            $query->whereIn('id', Score::where('badge', $badge)->pluck('artifact_id'));
        }

        return view('marketplace', [
            'artifacts' => $query->orderByDesc('created_at')->get(),
            'badge' => $badge,
            'maxPrice' => $maxPrice,
            'badges' => HumanProofScore::badges(),
            'rules' => Rule::all(),
        ]);
    }
}
