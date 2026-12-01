<?php

namespace App\Http\Controllers;

use App\Services\OutreachMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: WorkOS profile, plan, SMTP status, and the shared
     * database status.
     */
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'plan' => $user->plan(),
            'smtpConfigured' => OutreachMailer::configured(),
            'smtpMissing' => OutreachMailer::missingVariables(),
            'sharedDbEnabled' => (bool) config('factory.shared_db_enabled'),
            'connection' => config('database.default'),
            'schema' => config('factory.schema'),
            'dbHost' => config('database.connections.pgsql.host'),
            'dbName' => config('database.connections.pgsql.database'),
        ]);
    }

    /**
     * Update the display name. Email and password live in WorkOS.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update(['name' => $validated['name']]);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }

    /**
     * Test database connection: query the configured shared database and
     * report exactly what answered.
     */
    public function testConnection(): RedirectResponse
    {
        try {
            $connection = DB::connection();
            $connection->getPdo();
            $driver = $connection->getDriverName();

            DB::select('select 1');

            $tables = [
                'app32_rules',
                'app32_targets',
                'app32_checks',
                'app32_teardowns',
                'app32_messages',
                'app32_outreach_events',
                'app32_plan_states',
            ];

            $missing = array_values(array_filter(
                $tables,
                fn (string $table) => ! Schema::hasTable($table)
            ));

            return redirect()->route('settings')->with(
                'status',
                'Database connection OK: driver '.$driver.', schema '.config('factory.schema').
                ', query "select 1" returned a row.'.
                ($missing ? ' Missing tables: '.implode(', ', $missing).' — run php artisan migrate.' : ' All 7 app tables present.')
            );
        } catch (\Throwable $e) {
            return redirect()->route('settings')->with(
                'error',
                'Database connection failed: '.$e->getMessage()
            );
        }
    }
}
