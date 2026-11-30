<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SharedDbTest extends TestCase
{
    public function test_every_table_the_app_uses_is_namespaced_for_the_shared_database(): void
    {
        foreach ([
            'local_only_users',
            'local_only_neighborhoods',
            'local_only_items',
            'local_only_rule_terms',
            'local_only_saves',
            'local_only_businesses',
            'local_only_featured_listings',
            'local_only_submission_reviews',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table.' was not created by the migrations.');
        }

        // Un-namespaced tables would collide with the other apps in the shared Postgres.
        $this->assertFalse(Schema::hasTable('users'));
    }

    public function test_the_app_runs_disconnected_from_the_shared_db_on_local_sqlite(): void
    {
        config(['factory.shared_db_enabled' => false]);

        $exit = Artisan::call('factory:db-status');
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Shared database: DISCONNECTED (local mode)', $output);
        $this->assertStringContainsString('Database reachable: yes (sqlite)', $output);
        $this->assertStringContainsString('App tables: present', $output);
    }

    public function test_the_app_reports_an_unreachable_shared_db_and_names_the_fix(): void
    {
        config([
            'factory.shared_db_enabled' => true,
            'database.connections.pgsql.host' => 'no-such-host.invalid',
        ]);

        $exit = Artisan::call('factory:db-status');
        $output = Artisan::output();

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('Shared database not reachable', $output);
        $this->assertStringContainsString('SHARED_DB_ENABLED=false', $output);
    }
}
