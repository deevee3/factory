<?php

namespace App\Http\Controllers;

use App\Models\Target;
use App\Models\Teardown;
use App\Services\TeardownGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TeardownController extends Controller
{
    /**
     * Teardowns page: the generated teardowns with issue, evidence, fix and
     * impact, plus the message each one produced.
     */
    public function index(): View
    {
        $user = Auth::user();

        $teardowns = Teardown::whereHas('target', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->orderByDesc('generated_at')->get();

        return view('teardowns.index', [
            'teardowns' => $teardowns,
            'targets' => $user->targets()->orderByDesc('created_at')->get(),
        ]);
    }

    /**
     * Generate teardown: build a teardown from the target's latest triggered
     * check and queue the outreach message. Pilot plan only (PRD auth tiers).
     */
    public function generate(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'target_id' => ['required', 'integer'],
        ]);

        if (! $user->isPaid()) {
            return redirect()->route('teardowns.index')
                ->with('error', 'Teardown generation is a Pilot feature. Subscribe on the Billing page ($49/mo) to generate teardowns.');
        }

        $target = Target::where('id', $validated['target_id'])
            ->where('user_id', $user->id)
            ->first();

        if (! $target) {
            return redirect()->route('teardowns.index')
                ->with('error', 'No target with that id belongs to your account. Add a target on the Target URLs page first.');
        }

        $teardown = (new TeardownGenerator())->generateFromLatestTrigger($target);

        if (! $teardown) {
            return redirect()->route('teardowns.index')
                ->with('error', 'No triggered check for "'.($target->url).'". Run a check on it first — a teardown needs evidence.');
        }

        return redirect()->route('teardowns.index')
            ->with('status', 'Teardown generated for '.$target->company.' and added to the outreach queue.');
    }
}
