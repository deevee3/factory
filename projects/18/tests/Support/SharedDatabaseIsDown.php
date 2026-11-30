<?php

namespace Tests\Support;

/**
 * Reproduces the PRD's "shared database unreachable" state without needing a
 * database server: the app is configured to use the shared iMac Postgres, but
 * the port is one nothing answers, so the connection fails fast.
 *
 * The app's default connection is restored in tearDown so the suite's own
 * in-memory database is not left in the middle of a transaction.
 */
trait SharedDatabaseIsDown
{
    protected function sharedDatabaseIsDown(): void
    {
        config(['factory.shared_db_enabled' => true]);
        config(['database.default' => 'pgsql']);
        config(['database.connections.pgsql.host' => '127.0.0.1']);
        config(['database.connections.pgsql.port' => 54321]);
    }

    protected function tearDown(): void
    {
        config(['factory.shared_db_enabled' => false]);
        config(['database.default' => 'sqlite']);

        parent::tearDown();
    }
}
