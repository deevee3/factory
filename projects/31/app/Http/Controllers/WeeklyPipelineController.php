<?php

namespace App\Http\Controllers;

use App\Models\AdCreative;
use App\Models\BriefPack;
use App\Models\Product;
use App\Models\Rule;
use App\Services\BriefGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Weekly pipeline (PRD page "Weekly pipeline").
 *
 * Shows the current week's target and the packs generated for it, and creates
 * a pack with target_count taken from the plan. Pack status moves through
 * generated -> exported -> archived.
 */
class WeeklyPipelineController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $limits = $user->limits();
        $weekStart = now()->startOfWeek();

        return view('weekly', [
            'user' => $user,
            'limits' => $limits,
            'weekStart' => $weekStart,
            'winners' => AdCreative::availableFor($user)->get(),
            'target' => min((int) $user->weekly_target, $limits->max_variations),
            'packsThisWeek' => BriefPack::where('user_id', $user->id)
                ->where('week_start', $weekStart)
                ->orderBy('created_at')
                ->get(),
            'packs' => BriefPack::where('user_id', $user->id)->orderBy('created_at', 'desc')->get(),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer'],
            'winner_id' => ['nullable', 'integer'],
        ]);

        $user = Auth::user();
        $limits = $user->limits();
        $weekStart = now()->startOfWeek();

        $packsThisWeek = BriefPack::where('user_id', $user->id)->where('week_start', $weekStart)->count();

        if ($packsThisWeek >= $limits->max_weekly_packs) {
            return redirect()->route('weekly')
                ->with('error', 'Your plan allows '.$limits->max_weekly_packs.' pack(s) per week. Archive one or upgrade on the Billing page.');
        }

        $winner = null;

        if ($validated['winner_id'] ?? null) {
            $winner = AdCreative::availableFor($user)->find($validated['winner_id']);
        }

        if ($winner === null) {
            $defaultWinnerId = Rule::where('rule_type', 'winner_selection')
                ->where('key', 'default_winner')->first()?->value ?? 'W1';

            $winner = AdCreative::availableFor($user)->where('winner_id', $defaultWinnerId)->first()
                ?? AdCreative::availableFor($user)->first();
        }

        if ($winner === null) {
            return redirect()->route('weekly')
                ->with('error', 'No winning creative is available. Import ad data or use the seeded winners first.');
        }

        $product = Product::availableFor($user)->find($validated['product_id'] ?? null)
            ?? Product::availableFor($user)->first();

        $target = min((int) $user->weekly_target, $limits->max_variations);

        $pack = BriefPack::create([
            'user_id' => $user->id,
            'product_id' => $product?->id,
            'winner_id' => $winner->id,
            'week_start' => $weekStart,
            'target_count' => $target,
            'status' => 'generated',
        ]);

        foreach (new BriefGenerator()->generate($winner, $target) as $brief) {
            $pack->briefs()->create($brief);
        }

        return redirect()->route('packs.show', $pack)
            ->with('status', 'Weekly pack created for the week starting '.$weekStart->toDateString().'.');
    }
}
