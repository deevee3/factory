<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invite;
use App\Models\OrgResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Client list and client home (PRD pages "Client list" and "Client home").
 *
 * Pilot Org limits are enforced here by a query, not by hiding the button:
 * creating the 21st client in a pilot org is refused with the reason and the
 * repair action (buy the Org License).
 */
class ClientController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('dashboard')->with('error', 'Only org staff can open the client list.');
        }

        $org = $user->org;

        if (! $org) {
            return redirect()->route('login')->with('error', 'Your account is not attached to an organization yet.');
        }

        $filter = $request->query('status', 'all');

        $clients = Client::where('org_id', $org->id)->orderBy('display_name')->get();

        if ($filter === 'completed') {
            $clients = $clients->filter(fn (Client $client) => $client->hasCompleted());
        } elseif ($filter === 'incomplete') {
            $clients = $clients->filter(fn (Client $client) => ! $client->hasCompleted());
        }

        return view('clients.index', [
            'org' => $org,
            'clients' => $clients,
            'filter' => $filter,
            'maxClients' => $org->maxClients(),
        ]);
    }

    /**
     * Staff create a client record and its invite link in one step: the invite
     * is the WorkOS sign-in link the client uses, and it expires after 7 days.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('dashboard')->with('error', 'Only org staff can add clients.');
        }

        $org = $user->org;

        if (! $org) {
            return redirect()->route('login')->with('error', 'Your account is not attached to an organization yet.');
        }

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email'],
            'housing_situation' => ['nullable', 'string', 'max:500'],
        ]);

        $max = $org->maxClients();

        if ($max !== null && Client::where('org_id', $org->id)->count() >= $max) {
            return redirect()->route('clients.index')->with(
                'error',
                'Pilot limit reached: a Pilot Org can hold '.$max.' clients. Purchase the Org License ($1,000 one-time) on the Billing page for unlimited clients, or archive an existing client.'
            );
        }

        $client = Client::create([
            'org_id' => $org->id,
            'display_name' => $validated['display_name'],
            'housing_situation' => $validated['housing_situation'] ?? null,
            'instability_notes' => null,
            'desired_stability' => null,
            'status' => 'active',
        ]);

        $invite = Invite::createFor($org, $client, $validated['email']);

        return redirect()->route('clients.show', $client)
            ->with('status', 'Client added. Invite link created (expires '.$invite->expires_at->format('M j, Y').'): '.route('invites.show', $invite->token));
    }

    /**
     * Client home: current housing situation, instability notes, desired
     * stability, current anchor, next action, completion status, and the org's
     * resources. Staff in the same org and the client themself can open it.
     */
    public function show(Request $request, Client $client): View|RedirectResponse
    {
        $user = $request->user();

        if (! $client->canAccess($user)) {
            return redirect()->route('dashboard')->with('error', 'This client belongs to another organization.');
        }

        if ($client->status === 'inactive' && ! $user->isStaff()) {
            return redirect()->route('login')->with(
                'error',
                'This client account has been deactivated by their organization. Their anchor history is still available to staff.'
            );
        }

        $org = $client->org;
        $anchor = $client->activeAnchor();

        return view('clients.show', [
            'client' => $client,
            'org' => $org,
            'anchor' => $anchor,
            'action' => $anchor?->nextAction(),
            'sample' => $anchor === null ? $org->sampleAnchor() : null,
            'resources' => OrgResource::where('org_id', $org->id)->whereNotNull('published_at')->orderBy('title')->get(),
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $user = $request->user();

        if (! $client->canAccess($user)) {
            return redirect()->route('dashboard')->with('error', 'This client belongs to another organization.');
        }

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:120'],
            'housing_situation' => ['nullable', 'string', 'max:500'],
            'instability_notes' => ['nullable', 'string', 'max:500'],
            'desired_stability' => ['nullable', 'string', 'max:500'],
        ]);

        $client->update($validated);

        return redirect()->route('clients.show', $client)->with('status', 'Client details saved.');
    }

    /**
     * Send a client their WorkOS sign-in link. The invite record is what the
     * link is built from, and it expires 7 days later.
     */
    public function invite(Request $request, Client $client): RedirectResponse
    {
        $user = $request->user();

        if (! $client->isOrgStaff($user)) {
            return redirect()->route('clients.index')->with('error', 'Only staff of this client’s organization can send an invite.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $invite = Invite::createFor($user->org, $client, $validated['email']);

        return redirect()->route('clients.show', $client)
            ->with('status', 'Invite link created (expires '.$invite->expires_at->format('M j, Y').'): '.route('invites.show', $invite->token));
    }

    /**
     * Deactivate a client account without deleting their anchor history: the
     * client record and its anchors stay, the sign-in is closed.
     */
    public function deactivate(Request $request, Client $client): RedirectResponse
    {
        $user = $request->user();

        if (! $client->isOrgStaff($user)) {
            return redirect()->route('clients.index')->with('error', 'Only staff of this client’s organization can deactivate it.');
        }

        $client->update(['status' => 'inactive']);

        return redirect()->route('clients.show', $client)
            ->with('status', 'Client account deactivated. Their anchor history is still here.');
    }

    public function activate(Request $request, Client $client): RedirectResponse
    {
        $user = $request->user();

        if (! $client->isOrgStaff($user)) {
            return redirect()->route('clients.index')->with('error', 'Only staff of this client’s organization can reactivate it.');
        }

        $client->update(['status' => 'active']);

        return redirect()->route('clients.show', $client)->with('status', 'Client account reactivated.');
    }
}
