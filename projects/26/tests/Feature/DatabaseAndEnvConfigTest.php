<?php

namespace Tests\Feature;

use App\Models\BillingPlan;
use App\Models\Rule;
use Tests\TestCase;

class DatabaseAndEnvConfigTest extends TestCase
{
    /**
     * Nothing is hard-coded: the shared iMac Postgres is used when
     * SHARED_DB_ENABLED=true, the app is namespaced by DB_SCHEMA so apps
     * sharing one database never collide, and SHARED_DB_ENABLED=false runs
     * the app disconnected on local SQLite without losing the app.
     */
    public function test_app_settings_come_from_the_environment(): void
    {
        // phpunit.xml sets SHARED_DB_ENABLED=false and DB_SCHEMA=plainpage.
        $this->assertSame('PlainPage', config('app.name'));
        $this->assertFalse(config('factory.shared_db_enabled'));
        $this->assertSame('plainpage', config('factory.schema'));
        $this->assertSame('PlainPage', config('theme.name'));
    }

    public function test_shared_database_is_namespaced_by_the_app_schema(): void
    {
        // Per-app schema inside the shared Postgres: every table of this app
        // lives in the plainpage schema, so apps sharing one database do not
        // collide.
        $this->assertSame('plainpage', config('database.connections.pgsql.search_path'));
        $this->assertSame('pgsql', config('database.connections.pgsql.driver'));
    }

    public function test_app_runs_disconnected_when_the_shared_database_is_disabled(): void
    {
        $this->assertSame('sqlite', config('database.default'));

        // Disconnected mode keeps the whole app working: the PRD tables exist
        // and the seed rows are readable (14 banned words, 9 allowed words,
        // 3 plans).
        $this->assertSame(23, Rule::count());
        $this->assertSame(14, Rule::where('type', 'banned')->count());
        $this->assertSame(9, Rule::where('type', 'allowed')->count());
        $this->assertSame(3, BillingPlan::count());
    }
}
