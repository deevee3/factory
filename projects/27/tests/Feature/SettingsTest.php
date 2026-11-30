<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_the_settings_page_shows_the_workos_identity_role_and_plan(): void
    {
        $user = User::factory()->create([
            'workos_id' => 'settings_user',
            'email' => 'dana@example.com',
            'name' => 'Dana Reyes',
            'plan_status' => 'monthly',
            'credits' => 2,
        ]);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSee('dana@example.com');
        $response->assertSee('Dana Reyes');
        $response->assertSee('monthly');
        $response->assertSee('Credits');
    }

    public function test_notification_preferences_are_saved_and_read_back(): void
    {
        $user = User::factory()->create(['workos_id' => 'settings_prefs']);

        $response = $this->actingAs($user)->put('/settings', [
            'name' => 'Dana Reyes',
            'notify_queued' => true,
            'notify_needs_user' => false,
            'notify_outcome' => true,
        ]);

        $response->assertRedirect('/settings');

        $user = $user->fresh();
        $this->assertTrue($user->wantsNotification('queued'));
        $this->assertFalse($user->wantsNotification('needs_user'));
        $this->assertTrue($user->wantsNotification('outcome'));
    }

    public function test_preferences_default_to_on_for_a_new_account(): void
    {
        $user = User::factory()->create(['workos_id' => 'settings_default']);

        $this->assertTrue($user->wantsNotification('queued'));
        $this->assertTrue($user->wantsNotification('needs_user'));
        $this->assertTrue($user->wantsNotification('outcome'));
    }

    public function test_only_an_admin_can_change_roles_and_the_change_moves_access(): void
    {
        $admin = User::factory()->admin()->create(['workos_id' => 'role_admin']);
        $user = User::factory()->create(['workos_id' => 'role_user']);

        $this->actingAs($user)->post(route('settings.role', $user), ['role' => 'agent'])->assertRedirect('/dashboard');
        $this->assertSame('user', $user->fresh()->role);

        $this->actingAs($admin)->post(route('settings.role', $user), ['role' => 'agent'])->assertRedirect('/settings');
        $this->assertSame('agent', $user->fresh()->role);

        $this->actingAs($user->fresh())->get('/agent-desk')->assertOk();
    }

    public function test_an_invalid_role_is_rejected(): void
    {
        $admin = User::factory()->admin()->create(['workos_id' => 'role_admin_bad']);
        $user = User::factory()->create(['workos_id' => 'role_user_bad']);

        $response = $this->actingAs($admin)->post(route('settings.role', $user), ['role' => 'superuser']);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
        $this->assertSame('user', $user->fresh()->role);
    }
}
