<?php

namespace Tests\Feature;

use App\Models\Calculation;
use App\Models\User;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_the_account_page_shows_the_workos_profile_and_plan(): void
    {
        $user = User::factory()->create([
            'workos_id' => 'user_settings_1',
            'email' => 'freelancer.maya@example.com',
            'name' => 'Maya',
        ]);

        Calculation::create([
            'user_id' => $user->id,
            'project_value' => 6000,
            'expenses' => 500,
            'target_profit' => 1300,
            'estimated_hours' => 20,
            'hourly_rate' => 210,
            'valid' => true,
        ]);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSee('freelancer.maya@example.com');
        $response->assertSee('Maya');
        $response->assertSee('Free');
        $response->assertSee('Saved calculations:');
        $response->assertSee('Log out');
        // No local password exists: WorkOS (Albert Pass) is the only sign-in.
        $response->assertDontSee('type="password"');
    }

    public function test_the_display_name_can_be_changed(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_settings_2']);

        $response = $this->actingAs($user)->put('/settings', ['name' => 'Maya O.']);

        $response->assertRedirect('/settings');

        $this->assertSame('Maya O.', $user->fresh()->name);
    }
}
