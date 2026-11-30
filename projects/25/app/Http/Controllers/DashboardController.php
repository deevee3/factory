<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\OrgResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Org dashboard: staff see client count, completed anchors, next actions,
 * org resources, and billing status. A signed-in client who lands here is
 * sent to their own home page.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isClient()) {
            $client = $user->client;

            if (! $client) {
                return redirect()->route('help')->with(
                    'error',
                    'Your account is not linked to a client record yet. Ask your caseworker to send a new invite link.'
                );
            }

            if ($client->status === 'inactive') {
                return redirect()->route('login')->with(
                    'error',
                    'This client account has been deactivated by their organization. Their anchor history is still available to staff.'
                );
            }

            return redirect()->route('clients.show', $client);
        }

        $org = $user->org;

        if (! $org) {
            return redirect()->route('login')->with(
                'error',
                'Your account is not attached to an organization yet. Ask an org admin to add your access in Settings.'
            );
        }

        $clients = $org->clients()->orderBy('display_name')->get();

        return view('dashboard', [
            'org' => $org,
            'clients' => $clients,
            'clientCount' => $clients->count(),
            'completedCount' => $clients->filter(fn (Client $client) => $client->hasCompleted())->count(),
            'nextActions' => $clients->map(fn (Client $client) => [
                'client' => $client,
                'anchor' => $client->activeAnchor(),
                'action' => $client->activeAnchor()?->nextAction(),
            ])->filter(fn (array $row) => $row['action'] !== null),
            'resources' => OrgResource::where('org_id', $org->id)->whereNotNull('published_at')->orderBy('title')->get(),
            'maxClients' => $org->maxClients(),
        ]);
    }
}
