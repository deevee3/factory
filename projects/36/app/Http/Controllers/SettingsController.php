<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\PlanAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: WorkOS profile, plan status, saved assessments,
     * JSON export, and the shared database connection status.
     */
    public function show(): View
    {
        $user = Auth::user();

        return view('settings', [
            'user' => $user,
            'access' => PlanAccess::forUser($user->id),
            'assessments' => Assessment::where('user_id', $user->id)->latest('id')->get(),
            'connection' => $this->connectionStatus(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }

    /**
     * Honest report of whether this app is pointed at the shared iMac
     * database right now.
     */
    private function connectionStatus(): array
    {
        $shared = (bool) config('factory.shared_db_enabled');

        try {
            DB::connection()->getPdo();
            $reachable = true;
        } catch (\Throwable $e) {
            $reachable = false;
        }

        return [
            'enabled' => $shared,
            'driver' => config('database.default'),
            'schema' => config('factory.schema'),
            'host' => config('database.connections.pgsql.host'),
            'database' => config('database.connections.pgsql.database'),
            'reachable' => $reachable,
        ];
    }
}
