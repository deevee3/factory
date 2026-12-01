<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Team;
use App\Models\WebhookToken;
use App\Services\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeamController
{
    public function __construct(private Workspace $workspace)
    {
    }

    /*
     * Team workspace: the teams you belong to, a new team, members, and the
     * webhook endpoint for this app.
     */
    public function workspace(Request $request): View
    {
        $team = $this->workspace->current($request);

        return view('team/index', [
            'team' => $team,
            'teams' => $request->user()->teams(),
            'members' => $team->members()->orderBy('id')->get(),
            'webhookUrl' => route('webhook.intake'),
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $team = Team::create([
            'name' => $validated['name'],
            'plan' => 'free_demo',
        ]);

        Member::create([
            'workos_user_id' => $request->user()->id,
            'email' => $request->user()->email,
            'team_id' => $team->id,
            'role' => 'owner',
        ]);

        $request->session()->put('undo_ledger_team', $team->id);

        return redirect()->route('team.workspace')
            ->with('status', 'Team created: '.$team->name);
    }

    /*
     * Assign a member by email. The person is linked to their WorkOS identity
     * on their first sign-in.
     */
    public function addMember(Request $request): RedirectResponse
    {
        $team = $this->workspace->current($request);

        if (! $team->isOwner($request->user())) {
            return redirect()->route('team.workspace')
                ->with('error', 'Only the team owner can assign members.');
        }

        if (! $team->isPaid()) {
            return redirect()->route('team.workspace')
                ->with('error', 'Team members are part of the Team pilot plan.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', 'string', 'in:owner,member'],
        ]);

        $existing = Member::query()
            ->where('team_id', $team->id)
            ->where('email', strtolower($validated['email']))
            ->first();

        if ($existing !== null) {
            return redirect()->route('team.workspace')
                ->with('error', $validated['email'].' is already a member of this team.');
        }

        Member::create([
            'workos_user_id' => null,
            'email' => strtolower($validated['email']),
            'team_id' => $team->id,
            'role' => $validated['role'],
        ]);

        return redirect()->route('team.workspace')
            ->with('status', $validated['email'].' added to '.$team->name.' as a '.$validated['role'].'.');
    }

    /*
     * Webhook settings: the intake endpoint, its token status, and the most
     * recent submissions the endpoint stored.
     */
    public function webhook(Request $request): View
    {
        $team = $this->workspace->current($request);

        return view('team/webhook', [
            'team' => $team,
            'teams' => $request->user()->teams(),
            'tokens' => $team->webhookTokens()->orderBy('id')->get(),
            'submissions' => $team->actions()
                ->whereNull('created_by')
                ->orderBy('id', 'desc')
                ->limit(10)
                ->get(),
            'webhookUrl' => route('webhook.intake'),
        ]);
    }

    public function generateToken(Request $request): RedirectResponse
    {
        $team = $this->workspace->current($request);

        if (! $team->isOwner($request->user())) {
            return redirect()->route('webhook.index')
                ->with('error', 'Only the team owner can generate a webhook token.');
        }

        if (! $team->isPaid()) {
            return redirect()->route('webhook.index')
                ->with('error', 'Webhook intake is part of the Team pilot plan. Subscribe from the billing page first.');
        }

        $token = WebhookToken::create([
            'team_id' => $team->id,
            'token' => Str::random(24),
            'status' => 'active',
        ]);

        $team->update(['webhook_token' => $token->token]);

        return redirect()->route('webhook.index')
            ->with('status', 'Webhook token generated: '.$token->token);
    }

    public function revokeToken(Request $request): RedirectResponse
    {
        $team = $this->workspace->current($request);

        if (! $team->isOwner($request->user())) {
            return redirect()->route('webhook.index')
                ->with('error', 'Only the team owner can revoke a webhook token.');
        }

        $token = $team->activeWebhookToken();

        if ($token === null) {
            return redirect()->route('webhook.index')
                ->with('error', 'There is no active webhook token to revoke.');
        }

        $token->update(['status' => 'revoked']);
        $team->update(['webhook_token' => null]);

        return redirect()->route('webhook.index')
            ->with('status', 'Webhook intake disabled. Submissions with this token are rejected now.');
    }
}
