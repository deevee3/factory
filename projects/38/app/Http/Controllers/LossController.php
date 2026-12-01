<?php

namespace App\Http\Controllers;

use App\Models\CooldownAction;
use App\Models\Loss;
use App\Models\PlatformFee;
use App\Services\HangoverRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LossController extends Controller
{
    /**
     * The hangover log form: loss amount, platform, time, hours spent, hourly
     * value, missed opportunity, emotional trigger.
     */
    public function create(): View
    {
        return view('losses.create', [
            'platforms' => PlatformFee::orderBy('platform')->get(),
        ]);
    }

    /**
     * Save the log, calculate the hangover cost, store the risk flag, and
     * store the cooldown recommendation the loop starts from.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'loss_amount' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'platform' => ['required', 'string', 'max:60'],
            'loss_time' => ['required', 'date'],
            'hours_spent' => ['required', 'numeric', 'min:0', 'max:24'],
            'hourly_value' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'missed_opportunity' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'emotion' => ['required', 'string', 'in:anger,regret,fomo,revenge_trade'],
        ]);

        $user = $request->user();

        if (! $user->isPaid() && $user->losses()->count() >= HangoverRules::FREE_LOG_LIMIT) {
            return redirect()->route('billing')->with(
                'error',
                'The free plan includes one hangover log. Upgrade to Hangover Recovery ($9/mo) for the full logbook, the deposit-limit due list, and the weekly review.'
            );
        }

        $loss = Loss::create([
            'user_id' => $user->id,
            'loss_amount' => $validated['loss_amount'],
            'platform' => $validated['platform'],
            'loss_time' => $validated['loss_time'],
            'hours_spent' => $validated['hours_spent'],
            'hourly_value' => HangoverRules::resolveHourlyValue(
                isset($validated['hourly_value']) ? (float) $validated['hourly_value'] : null,
                $user
            ),
            'missed_opportunity' => $validated['missed_opportunity'] ?? 0,
            'emotion' => $validated['emotion'],
        ]);

        $riskFlag = HangoverRules::recordRiskFlag($user);
        $recommendation = HangoverRules::recommendation($loss, $user);

        CooldownAction::create([
            'user_id' => $user->id,
            'loss_id' => $loss->id,
            'action_type' => HangoverRules::primaryAction($recommendation),
        ]);

        return redirect()->route('dashboard')->with(
            'status',
            'Logged: $'.number_format($loss->loss_amount, 2).' on '.$loss->platform.'. Hangover cost: $'.number_format($loss->cost(), 2).' '.$riskFlag.'. Recommended: '.$recommendation.'.'
        );
    }

    /**
     * The logbook, filtered by date, platform, and emotion.
     */
    public function index(Request $request): View
    {
        $request->validate([
            'date' => ['nullable', 'date'],
            'platform' => ['nullable', 'string', 'max:60'],
            'emotion' => ['nullable', 'string', 'max:30'],
        ]);

        $losses = Loss::where('user_id', $request->user()->id)
            ->when($request->filled('date'), fn ($query) => $query->whereDate('loss_time', $request->input('date')))
            ->when($request->filled('platform'), fn ($query) => $query->where('platform', $request->input('platform')))
            ->when($request->filled('emotion'), fn ($query) => $query->where('emotion', $request->input('emotion')))
            ->orderBy('loss_time', 'desc')
            ->get();

        return view('losses.index', [
            'losses' => $losses,
            'platforms' => PlatformFee::orderBy('platform')->get(),
            'filters' => [
                'date' => $request->input('date'),
                'platform' => $request->input('platform'),
                'emotion' => $request->input('emotion'),
            ],
        ]);
    }

    /**
     * Delete one of the signed-in user's own logs.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $loss = Loss::where('user_id', $request->user()->id)->findOrFail($id);

        $loss->delete();

        return redirect()->route('settings')
            ->with('status', 'Log deleted. Its cooldown action went with it.');
    }
}
