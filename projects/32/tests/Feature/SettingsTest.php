<?php

namespace Tests\Feature;

use App\Models\PlanState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Feature\Concerns\SignalTeardownUser;

class SettingsTest extends TestCase
{
    use SignalTeardownUser;

    /**
     * The test transaction stays on the SQLite connection even when the test
     * points the app at an unreachable database for the failure path.
     */
    protected $connectionsToTransact = ['sqlite'];

    public function test_settings_shows_the_workos_profile_plan_smtp_and_database_status(): void
    {
        $user = $this->makeUser(true);
        $this->actingAs($user);

        $response = $this->get('/settings');

        $response->assertOk();
        $response->assertSee($user->email);
        $response->assertSee('WorkOS user id');
        $response->assertSee('Pilot');
        $response->assertSee('SMTP status');
        $response->assertSee('Shared database status');
        $response->assertSee('Disconnected — running on local SQLite');
        $response->assertSee('Test database connection');
    }

    public function test_settings_names_the_missing_smtp_variables_when_send_is_off(): void
    {
        $this->actingAs($this->makeUser());

        $response = $this->get('/settings');

        $response->assertOk();
        $response->assertSee('SMTP_HOST');
        $response->assertSee('SMTP_USERNAME');
        $response->assertSee('SMTP_PASSWORD');
    }

    public function test_the_display_name_can_be_updated(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $response = $this->put('/settings', ['name' => 'Outreach Operator']);

        $response->assertRedirect('/settings');
        $this->assertStringContainsString('Account updated', session('status'));
        $this->assertSame('Outreach Operator', $user->fresh()->name);
    }

    public function test_the_database_test_button_reports_a_working_connection(): void
    {
        $this->actingAs($this->makeUser());

        $response = $this->post('/settings/test-db');

        $response->assertRedirect('/settings');
        $this->assertStringContainsString('Database connection OK', session('status'));
        $this->assertStringContainsString('All 7 app tables present', session('status'));
    }

    public function test_the_database_test_button_reports_the_failure_with_the_real_error(): void
    {
        $this->actingAs($this->makeUser());

        config(['database.connections.broken' => [
            'driver' => 'sqlite',
            'database' => '/definitely/does/not/exist.db',
        ]]);
        config(['database.default' => 'broken']);

        $response = $this->post('/settings/test-db');

        $response->assertRedirect('/settings');
        $this->assertStringContainsString('Database connection failed', session('error'));
        $this->assertStringContainsString('does not exist', strtolower(session('error')));
    }
}
