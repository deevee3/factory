<?php

namespace App\Services;

use App\Models\ActionRule;
use App\Models\BillingPlan;
use App\Models\Member;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;

/*
 * Workspaces (teams). A signed-in WorkOS user is linked to a team: an
 * existing membership invited by email, an existing team, or a new team of
 * their own. A new team gets the PRD's three sample actions so the undo
 * control is visible on the first dashboard load.
 */
class Workspace
{
    public function __construct(private ActionTrail $trail)
    {
    }

    /*
     * The team the signed-in user is working in: the ?team= parameter, the
     * session, the first team they belong to, or a new personal workspace.
     * Switching teams is only allowed for teams the user belongs to.
     */
    public function current(Request $request, ?int $teamId = null): Team
    {
        $user = $request->user();

        if ($teamId === null) {
            $candidate = $request->query('team') ?? $request->session()->get('undo_ledger_team');
            $teamId = $candidate === null ? null : (int) $candidate;
        }

        if ($teamId !== null) {
            $team = Team::find($teamId);

            if ($team !== null && $team->hasMember($user)) {
                $request->session()->put('undo_ledger_team', $team->id);

                return $team;
            }
        }

        return $this->ensureForUser($user);
    }

    public function ensureForUser(User $user): Team
    {
        /*
         * A teammate invited by email before signing in gets linked to their
         * WorkOS identity here.
         */
        $invited = Member::query()
            ->where('email', $user->email)
            ->whereNull('workos_user_id')
            ->orderBy('id')
            ->first();

        if ($invited !== null) {
            $invited->update(['workos_user_id' => $user->id]);

            return $invited->team;
        }

        $team = Team::firstForUser($user);

        if ($team !== null) {
            return $team;
        }

        $team = Team::create([
            'name' => $user->name."'s workspace",
            'plan' => 'free_demo',
        ]);

        Member::create([
            'workos_user_id' => $user->id,
            'email' => $user->email,
            'team_id' => $team->id,
            'role' => 'owner',
        ]);

        BillingPlan::create([
            'team_id' => $team->id,
            'plan_name' => 'Free demo',
            'status' => 'active',
            'started_at' => now(),
        ]);

        $this->provisionSampleActions($team, $user);

        return $team;
    }

    /**
     * The shipped rule rows become sample actions in the team timeline,
     * executed as the rule table describes, so the reversible/irreversible
     * difference is immediately visible.
     */
    public function provisionSampleActions(Team $team, ?User $user): void
    {
        foreach (ActionRule::query()->orderBy('id')->get() as $rule) {
            $action = $this->trail->create($team, [
                'action_type' => $rule->action_type,
                'intent' => $rule->intent,
                'target' => $rule->target,
                'expected_effect' => $rule->expected_effect,
            ], $user, 'sample');

            if ($rule->status === 'executed') {
                $this->trail->execute($action, $user);
            }
        }
    }
}
