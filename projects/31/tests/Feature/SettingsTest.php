<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdLoopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new AdLoopSeeder())->run();
    }

    private function user(): User
    {
        return User::firstOrCreate(
            ['workos_id' => 'workos_settings'],
            [
                'name' => 'Settings Operator',
                'email' => 'settings@example.com',
            ],
        );
    }

    public function test_settings_page_reports_the_database_connection_state(): void
    {
        $response = $this->actingAs($this->user())->get('/settings');

        $response->assertOk();
        $response->assertSee('DISCONNECTED');
        $response->assertSee('schema: app_31');
    }

    public function test_weekly_target_is_saved_and_capped_by_the_plan(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->put('/settings', [
            'name' => 'Settings Operator',
            'weekly_target' => 5,
            'export_format' => 'json',
            'timezone' => 'America/New_York',
        ]);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('status');

        $fresh = $user->fresh();
        $this->assertSame(5, $fresh->weekly_target);
        $this->assertSame('json', $fresh->export_format);
        $this->assertSame('America/New_York', $fresh->timezone);

        $response = $this->actingAs($user)->put('/settings', [
            'name' => 'Settings Operator',
            'weekly_target' => 100,
            'export_format' => 'csv',
            'timezone' => 'UTC',
        ]);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('error');
        $this->assertSame(5, $user->fresh()->weekly_target);
    }

    public function test_disconnecting_flips_only_the_shared_db_line_in_env(): void
    {
        $envPath = base_path('.env');
        $original = is_file($envPath) ? file_get_contents($envPath) : null;

        if ($original === null) {
            file_put_contents($envPath, "APP_NAME=AdLoop\nSHARED_DB_ENABLED=true\nDB_SCHEMA=app_31\n");
        }

        try {
            $this->actingAs($this->user())->post('/settings/db', ['action' => 'disconnect']);

            $contents = file_get_contents($envPath);

            $this->assertStringContainsString('SHARED_DB_ENABLED=false', $contents);
            $this->assertStringContainsString('DB_SCHEMA=app_31', $contents);

            $this->actingAs($this->user())->post('/settings/db', ['action' => 'connect']);

            $this->assertStringContainsString('SHARED_DB_ENABLED=true', file_get_contents($envPath));
        } finally {
            if ($original === null) {
                unlink($envPath);
            } else {
                file_put_contents($envPath, $original);
            }
        }
    }

    public function test_billing_page_lists_adloop_plans_without_faking_checkout(): void
    {
        $response = $this->actingAs($this->user())->get('/billing');

        $response->assertOk();
        $response->assertSee('Free proof-only pilot');
        $response->assertSee('Starter');
        $response->assertSee('$1,500');
        $response->assertSee('4-week sprint');
        $response->assertSee("Billing isn't set up yet.", false);
    }
    public function test_db_status_command_reports_the_namespaced_users_table(): void
    {
        $this->artisan('factory:db-status')
            ->expectsOutputToContain('Users table: present')
            ->assertExitCode(0);
    }
}
