<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account and app connection status: the WorkOS (Albert Pass) identity,
     * the callback URL this app registered, the branding theme, and whether
     * the app is pointed at the shared database.
     */
    public function show(): View
    {
        $shared = (bool) config('factory.shared_db_enabled');
        $reachable = false;
        $driver = config('database.default');
        $tablesPresent = false;

        try {
            DB::connection()->getPdo();
            $reachable = true;
            $tablesPresent = Schema::hasTable('local_only_items');
        } catch (\Throwable $e) {
            // Reported below, never fatal: the settings page must load even
            // when the shared database is unreachable.
        }

        return view('settings', [
            'user' => request()->user(),
            'workosConfigured' => str_starts_with((string) config('workos.client_id'), 'client_')
                && (string) config('workos.api_key') !== '',
            'callbackUrl' => config('workos.redirect_url'),
            'sharedDbEnabled' => $shared,
            'dbHost' => config('database.connections.pgsql.host'),
            'dbSchema' => config('factory.schema'),
            'dbReachable' => $reachable,
            'dbTablesPresent' => $tablesPresent,
            'dbConnection' => $driver,
        ]);
    }

    /**
     * Update the display name. Email is managed by WorkOS and stays read-only.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }
}
