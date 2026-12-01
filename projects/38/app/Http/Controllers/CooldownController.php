<?php

namespace App\Http\Controllers;

use App\Models\CooldownAction;
use App\Models\Loss;
use App\Services\HangoverRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CooldownController extends Controller
{
    /**
     * The cooldown page: the calculated hangover cost, the risk flag, the
     * recommended action, and the boundary action the user can mark complete.
     */
    public function index(Request $request, ?int $lossId = null): View
    {
        $user = $request->user();

        $loss = $lossId
            ? Loss::where('user_id', $user->id)->findOrFail($lossId)
            : $user->latestLoss();

        return view('cooldown', [
            'user' => $user,
            'loss' => $loss,
            'cost' => $loss ? $loss->cost() : null,
            'breakdown' => $loss ? HangoverRules::costBreakdown($loss) : null,
            'riskFlag' => HangoverRules::recordRiskFlag($user),
            'recommendation' => $loss ? $loss->recommendation() : null,
            'actions' => $loss
                ? CooldownAction::where('user_id', $user->id)->where('loss_id', $loss->id)->orderBy('created_at')->get()
                : collect(),
            'completedPauses' => CooldownAction::where('user_id', $user->id)
                ->where('action_type', 'pause')
                ->whereNotNull('completed_at')
                ->count(),
        ]);
    }

    /**
     * Record the boundary action the user chooses for this loss.
     */
    public function choose(Request $request, int $lossId): RedirectResponse
    {
        $validated = $request->validate([
            'action_type' => ['required', 'string', 'in:'.implode(',', array_keys(CooldownAction::ACTIONS))],
        ]);

        $user = $request->user();
        $loss = Loss::where('user_id', $user->id)->findOrFail($lossId);

        $action = CooldownAction::updateOrCreate(
            ['user_id' => $user->id, 'loss_id' => $loss->id],
            ['action_type' => $validated['action_type'], 'completed_at' => null]
        );

        return redirect()->route('cooldown.loss', $loss->id)
            ->with('status', 'Boundary action stored: '.$action->actionLabel().'. Do it, then mark it complete.');
    }

    /**
     * Mark the chosen action complete. A free account can complete one pause;
     * paid accounts have no limit.
     */
    public function complete(Request $request, int $actionId): RedirectResponse
    {
        $user = $request->user();
        $action = CooldownAction::where('user_id', $user->id)->findOrFail($actionId);

        if ($action->isCompleted()) {
            return redirect()->route('cooldown.loss', $action->loss_id)
                ->with('status', 'Already marked complete. Keep the pause.');
        }

        if (! $user->isPaid()
            && $action->action_type === 'pause'
            && CooldownAction::where('user_id', $user->id)
                ->where('action_type', 'pause')
                ->whereNotNull('completed_at')
                ->count() >= HangoverRules::FREE_PAUSE_LIMIT) {
            return redirect()->route('billing')
                ->with('error', 'The free plan includes one completed 24-hour pause. Upgrade to Hangover Recovery ($9/mo) for unlimited pauses, the due list, and the weekly review.');
        }

        $action->update(['completed_at' => now()]);

        return redirect()->route('cooldown.loss', $action->loss_id)
            ->with('status', 'Pause marked complete. That is the point of this app.');
    }
}
