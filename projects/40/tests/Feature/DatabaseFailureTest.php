<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseFailureTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    public function test_the_dashboard_reports_the_database_problem_and_how_to_fix_it(): void
    {
        $this->signInCouple();

        // Simulate the shared Postgres being unreachable: the tables the app
        // needs are gone, so every query on them throws.
        Schema::drop('tether_check_ins');

        $response = $this->get('/dashboard');

        $response->assertOK();
        $response->assertSee('Database connection unavailable');
        $response->assertSee('php artisan factory:db-status');
        $response->assertSee('SHARED_DB_ENABLED=false');
    }
}
