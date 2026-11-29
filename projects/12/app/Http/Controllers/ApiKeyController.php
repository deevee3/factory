<?php

namespace App\Http\Controllers;

use App\Models\ApiKey;
use App\Models\AuditEvent;
use Illuminate\Http\RedirectResponse;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiKeyController extends Controller
{
    public function index(Request $request): View
    {
        $team = Team::forUser($request->user());

        return view('api-keys/index', [
            'team' => $team,
            'keys' => $team->apiKeys()->latest()->get(),
            // The raw key is shown once, right after it is generated; only the
            // hash is stored.
            'newKey' => $request->session()->pull('new_api_key'),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $team = Team::forUser($request->user());

        $rawKey = 'sg_'.bin2hex(random_bytes(24));

        ApiKey::create([
            'team_id' => $team->id,
            'key_hash' => hash('sha256', $rawKey),
            'key_prefix' => substr($rawKey, 0, 8),
            'created_at' => now(),
        ]);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'api_key_generated',
        ]);

        return redirect()->route('api-keys')->with('new_api_key', $rawKey)
            ->with('status', 'API key generated. Copy it now — SpendGate stores only the hash.');
    }

    public function revoke(Request $request, ApiKey $key): RedirectResponse
    {
        $team = Team::forUser($request->user());

        if ($key->team_id !== $team->id) {
            return redirect()->route('api-keys')->with('error', 'That key belongs to another team.');
        }

        $key->update(['revoked_at' => now()]);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'api_key_revoked: '.$key->key_prefix,
        ]);

        return redirect()->route('api-keys')->with('status', 'API key revoked. Requests using it now fail with 401.');
    }
}
