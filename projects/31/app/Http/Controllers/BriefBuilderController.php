<?php

namespace App\Http\Controllers;

use App\Models\AdCreative;
use App\Models\BriefPack;
use App\Models\Product;
use App\Services\BriefGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Brief builder (PRD page "Brief builder").
 *
 * Selects a product and a winning creative, applies the stored variation rules,
 * and saves a pack plus its brief rows. The target count is capped by the plan
 * unlocked in Billing (free 5, starter 20, full/sprint 100).
 */
class BriefBuilderController extends Controller
{
    public function create(): View
    {
        $user = Auth::user();

        return view('builder', [
            'user' => $user,
            'products' => Product::availableFor($user)->get(),
            'winners' => AdCreative::availableFor($user)->get(),
            'limits' => $user->limits(),
            'defaultWinnerId' => \App\Models\Rule::where('rule_type', 'winner_selection')
                ->where('key', 'default_winner')->first()?->value ?? 'W1',
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer'],
            'winner_id' => ['required', 'integer'],
            'target_count' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $user = Auth::user();
        $limits = $user->limits();

        $winner = AdCreative::availableFor($user)->find($validated['winner_id']);

        if ($winner === null) {
            return redirect()->route('briefs.create')
                ->with('error', 'That winning creative is not available to your account.');
        }

        if ($validated['target_count'] > $limits->max_variations) {
            return redirect()->route('briefs.create')
                ->with('error', 'Your plan ('.$user->plan.') unlocks '.$limits->max_variations.' variations. You asked for '.$validated['target_count'].'. Upgrade on the Billing page.');
        }

        $pack = BriefPack::create([
            'user_id' => $user->id,
            'product_id' => $validated['product_id'] ?? null,
            'winner_id' => $winner->id,
            'week_start' => now()->startOfWeek(),
            'target_count' => $validated['target_count'],
            'status' => 'generated',
        ]);

        foreach (new BriefGenerator()->generate($winner, $validated['target_count']) as $brief) {
            $pack->briefs()->create($brief);
        }

        return redirect()->route('packs.show', $pack)
            ->with('status', 'Generated '.$validated['target_count'].' brief(s) for a pack.');
    }

    /**
     * Add a product for brief packs. The PRD caps the free pilot at one
     * product; the plan's account allowance is the cap for paid plans.
     */
    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $user = Auth::user();
        $limits = $user->limits();

        if ($user->products()->count() >= $limits->max_ad_accounts) {
            return redirect()->route('briefs.create')
                ->with('error', 'Your plan ('.$user->plan.') allows '.$limits->max_ad_accounts.' product(s) — one per ad account. Upgrade on the Billing page.');
        }

        Product::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'price' => $validated['price'] ?? null,
            'status' => 'active',
        ]);

        return redirect()->route('briefs.create')->with('status', 'Product saved.');
    }
}
