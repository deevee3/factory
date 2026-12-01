<?php

namespace App\Http\Controllers;

use App\Models\RuleOverride;
use App\Models\Team;
use App\Services\UndoRules;
use App\Services\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController
{
    public function __construct(
        private Workspace $workspace,
        private UndoRules $rules,
    ) {
    }

    /*
     * Settings: account name, team name, members, webhook token, undo rule
     * overrides and the billing plan.
     */
    public function show(Request $request): View
    {
        $team = $this->workspace->current($request);

        return view('settings', [
            'user' => $request->user(),
            'team' => $team,
            'teams' => $request->user()->teams(),
            'members' => $team->members()->orderBy('id')->get(),
            'overrides' => $team->ruleOverrides()->orderBy('id')->get(),
            'rules' => $this->rules->shippedRules(),
            'billingPlans' => $team->billingPlans()->orderBy('id')->get(),
        ]);
    }

    /*
     * PUT /settings — save the account display name and, for the team owner,
     * the team name.
     */
    public function update(Request $request): RedirectResponse
    {
        $team = $this->workspace->current($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'team_name' => ['required', 'string', 'max:120'],
        ]);

        $request->user()->update(['name' => $validated['name']]);

        if (! $team->isOwner($request->user())) {
            return redirect()->route('settings')
                ->with('error', 'Only the team owner can rename the team. Account name saved.');
        }

        $team->update(['name' => $validated['team_name']]);

        return redirect()->route('settings')
            ->with('status', 'Settings saved.');
    }

    /*
     * A team override changes how Undo behaves for that team's actions.
     * Paid teams only.
     */
    public function addOverride(Request $request): RedirectResponse
    {
        $team = $this->workspace->current($request);

        if (! $team->isOwner($request->user())) {
            return redirect()->route('settings')
                ->with('error', 'Only the team owner can change undo rules.');
        }

        if (! $team->isPaid()) {
            return redirect()->route('settings')
                ->with('error', 'Undo rule overrides are part of the Team pilot plan.');
        }

        $validated = $request->validate([
            'action_type' => ['required', 'string', 'max:64'],
            'reversible' => ['required', 'string', 'in:yes,no'],
            'undo_behavior' => ['required', 'string', 'max:255'],
        ]);

        RuleOverride::updateOrCreate(
            ['team_id' => $team->id, 'action_type' => $validated['action_type']],
            [
                'reversible' => $validated['reversible'] === 'yes',
                'undo_behavior' => $validated['undo_behavior'],
                'created_by' => $request->user()->id,
            ],
        );

        return redirect()->route('settings')
            ->with('status', 'Undo rule for '.$validated['action_type'].' updated for '.$team->name.'.');
    }

    public function removeOverride(Request $request, int $id): RedirectResponse
    {
        $team = $this->workspace->current($request);
        $override = RuleOverride::query()->where('id', $id)->where('team_id', $team->id)->first();

        if ($override === null) {
            return redirect()->route('settings')->with('error', 'That override does not exist for this team.');
        }

        if (! $team->isOwner($request->user())) {
            return redirect()->route('settings')
                ->with('error', 'Only the team owner can remove an undo rule override.');
        }

        $override->delete();

        return redirect()->route('settings')
            ->with('status', 'Override removed; the shipped rule applies again.');
    }

    /*
     * GET /undo-ledger/settings — team settings as JSON.
     */
    public function apiShow(Request $request): JsonResponse
    {
        $team = $this->workspace->current($request);

        return response()->json([
            'team' => $team->name,
            'plan' => $team->plan,
            'webhook_token' => $team->activeWebhookToken()?->token,
            'members' => $team->members()->orderBy('id')->get()->map(fn ($member) => [
                'email' => $member->email,
                'role' => $member->role,
            ]),
            'rule_overrides' => $team->ruleOverrides()->orderBy('id')->get()->map(fn (RuleOverride $override) => [
                'action_type' => $override->action_type,
                'reversible' => $override->reversible,
                'undo_behavior' => $override->undo_behavior,
            ]),
        ]);
    }

    /*
     * PUT /undo-ledger/settings — update the team name (owner only).
     */
    public function apiUpdate(Request $request): JsonResponse
    {
        $team = $this->workspace->current($request);

        if (! $team->isOwner($request->user())) {
            return response()->json(['error' => 'Only the team owner can update team settings.'], 403);
        }

        $validated = $request->validate([
            'team_name' => ['required', 'string', 'max:120'],
        ]);

        $team->update(['name' => $validated['team_name']]);

        return response()->json([
            'team' => $team->name,
            'plan' => $team->plan,
        ]);
    }
}
