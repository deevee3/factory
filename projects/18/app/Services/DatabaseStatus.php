<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * The shared iMac database is connect-or-disconnect by env (SHARED_DB_ENABLED).
 * Quiet Den only connects; it never installs or manages the database server.
 *
 * When the shared database is unreachable, the app stays deployed: the account
 * page reports the status and the room pages refuse to read or write instead of
 * throwing.
 */
class DatabaseStatus
{
    public function enabled(): bool
    {
        return (bool) config('factory.shared_db_enabled');
    }

    public function reachable(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * A human-readable line for the account settings page.
     */
    public function summary(): string
    {
        if (! $this->enabled()) {
            return 'Disconnected — running on local SQLite (SHARED_DB_ENABLED=false).';
        }

        if (! $this->reachable()) {
            return 'Connected to the shared iMac database in config, but the host is not reachable right now.';
        }

        return 'Connected to the shared iMac database (schema '.config('factory.schema').').';
    }
}
