<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account + pipeline settings, and the shared-database connection status.
     * Email is managed by the shared Albert Pass WorkOS application and is
     * shown read-only.
     */
    public function show(): View
    {
        return view('settings', [
            'user' => Auth::user(),
            'limits' => Auth::user()->limits(),
            'db' => $this->dbStatus(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'weekly_target' => ['required', 'integer', 'min:1', 'max:100'],
            'export_format' => ['required', 'in:csv,json'],
            'timezone' => ['required', 'string', 'max:64'],
        ]);

        $user = Auth::user();
        $max = $user->limits()->max_variations;

        if ($validated['weekly_target'] > $max) {
            return redirect()->route('settings')
                ->with('error', 'Your plan ('.$user->plan.') caps weekly variations at '.$max.'. Upgrade on the Billing page to raise the target.');
        }

        $user->update($validated);

        return redirect()->route('settings')->with('status', 'Settings saved.');
    }

    /**
     * Connect / disconnect this app from the shared iMac database.
     *
     * Per the PRD this is an env change, not a deletion: it flips the single
     * SHARED_DB_ENABLED line in the app's own .env and leaves app code and
     * local files untouched.
     */
    public function database(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:connect,disconnect'],
        ]);

        $envPath = base_path('.env');

        if (! is_file($envPath)) {
            return redirect()->route('settings')
                ->with('error', 'No .env file found. Copy .env.example to .env first, then set SHARED_DB_ENABLED by hand.');
        }

        $contents = file_get_contents($envPath);
        $value = $validated['action'] === 'connect' ? 'true' : 'false';

        if (! preg_match('/^SHARED_DB_ENABLED=.*$/m', $contents)) {
            return redirect()->route('settings')
                ->with('error', 'The .env file has no SHARED_DB_ENABLED line to change.');
        }

        file_put_contents($envPath, preg_replace('/^SHARED_DB_ENABLED=.*$/m', 'SHARED_DB_ENABLED='.$value, $contents, 1));

        return redirect()->route('settings')
            ->with('status', $value === 'true'
                ? 'Shared database enabled in .env. Restart the app to reconnect.'
                : 'Shared database disabled in .env: the app now runs on local SQLite. Nothing else was touched.');
    }

    private function dbStatus(): array
    {
        $shared = (bool) config('factory.shared_db_enabled');

        $reachable = false;
        $error = null;

        try {
            DB::connection()->getPdo();
            $reachable = true;
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return [
            'enabled' => $shared,
            'connection' => config('database.default'),
            'schema' => config('factory.schema'),
            'host' => config('database.connections.pgsql.host'),
            'database' => config('database.connections.pgsql.database'),
            'reachable' => $reachable,
            'error' => $error,
        ];
    }
}
