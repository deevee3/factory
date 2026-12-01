<?php

namespace App\Http\Controllers;

use App\Models\Rule;
use App\Models\Target;
use Illuminate\Support\Facades\Auth;
use App\Services\TriggerCheck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TargetController extends Controller
{
    /**
     * Target URLs page: the add-target form and the list of targets with their
     * last check.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('targets.index', [
            'targets' => $user->targets()->orderByDesc('created_at')->get(),
            'rules' => Rule::orderBy('trigger_type')->get(),
            'freeTargetLimitReached' => ! $user->isPaid() && $user->targets()->count() >= 1,
        ]);
    }

    /**
     * Save a target row (app32_targets). Free accounts get one manual target;
     * Pilot unlocks unlimited targets.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'company' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:500'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_email' => ['required', 'email', 'max:255'],
            'trigger_type' => ['required', 'string', 'max:100'],
            'evidence_note' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! Rule::where('trigger_type', $validated['trigger_type'])->exists()) {
            return redirect()->route('targets.index')
                ->with('error', 'Unknown trigger type "'.($validated['trigger_type']).'". Pick one of the stored rules on the Trigger rules page.');
        }

        if (! $user->isPaid() && $user->targets()->count() >= 1) {
            return redirect()->route('targets.index')
                ->with('error', 'The Free plan allows one manual target. Subscribe to Pilot ($49/mo) on the Billing page for unlimited targets.');
        }

        $target = Target::create($validated + ['user_id' => $user->id]);

        return redirect()->route('targets.index')
            ->with('status', 'Target "'.($target->company).'" saved. Run a check to fetch it and apply the rule.');
    }

    /**
     * Run check: fetch the URL, apply the rule, insert an app32_checks row.
     */
    public function check(Request $request, Target $target): RedirectResponse
    {
        if ($target->user_id !== $request->user()->id) {
            return redirect()->route('targets.index')
                ->with('error', 'That target belongs to another account.');
        }

        $check = (new TriggerCheck())->run($target);

        return redirect()->route('targets.index')
            ->with('status', 'Check on '.$target->url.': '.self::describe($check));
    }

    private static function describe($check): string
    {
        return match ($check->status) {
            'triggered' => 'trigger found (severity '.$check->severity.') — '.$check->evidence_text,
            'no_trigger' => 'no trigger — '.$check->evidence_text,
            'fetch_failed' => 'the URL could not be fetched — '.$check->evidence_text,
            'rule_inactive' => 'no active rule for this trigger — '.$check->evidence_text,
            default => $check->status,
        };
    }
}
