<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HealthController extends Controller
{
    /**
     * The PRD's health check: app status plus the database this app is
     * currently connected to (shared Postgres or the local SQLite file).
     */
    public function index(): JsonResponse
    {
        $connection = config('database.default');
        $reachable = false;

        try {
            DB::connection()->getPdo();
            $reachable = true;
        } catch (\Throwable $e) {
            // Reported below as unreachable; never throw from /health.
        }

        return response()->json([
            'status' => $reachable ? 'ok' : 'degraded',
            'app' => config('theme.name'),
            'database' => [
                'shared_db_enabled' => (bool) config('factory.shared_db_enabled'),
                'connection' => $connection,
                'schema' => config('factory.schema'),
                'host' => config('database.connections.'.$connection.'.host') ?? null,
                'reachable' => $reachable,
                'requests_table' => $reachable && Schema::hasTable('recommender_requests'),
            ],
        ]);
    }
}
