<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_settings_reports_the_branding_the_workos_connection_and_the_db_mode(): void
    {
        $user = User::factory()->create(['name' => 'Over-the-Rhine regular']);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSee('#C8102E');
        $response->assertSee('#2E7D32');
        $response->assertSee('Archivo Black');
        $response->assertSee('IBM Plex Sans');
        $response->assertSee('http://localhost:8000/authenticate');
        $response->assertSee('Status: not configured');
        $response->assertSee('Disconnected from the shared database');
    }

    public function test_a_signed_in_user_can_change_their_display_name(): void
    {
        $user = User::factory()->create(['name' => 'Old name']);

        $response = $this->actingAs($user)->put('/settings', ['name' => 'Eden Park regular']);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('status');
        $this->assertSame('Eden Park regular', $user->fresh()->name);
    }

    public function test_a_display_name_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put('/settings', ['name' => '']);

        $response->assertRedirect();
        $response->assertSessionHas('errors');

        $this->assertNotSame('', $user->fresh()->name);
    }
}
