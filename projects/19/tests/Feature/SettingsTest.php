<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_a_user_can_update_their_app_profile_but_not_the_workos_email(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_settings', 'name' => 'Original Name']);
        $workosEmail = $user->email;

        $response = $this->actingAs($user)->put('/settings', [
            'display_name' => 'Priya Raman',
            'company' => 'Northgate Utilities',
            'contact_email' => 'priya@northgate.example',
        ]);

        $response->assertRedirect('/settings');

        $user->refresh();
        $this->assertSame('Priya Raman', $user->name);
        $this->assertSame('Priya Raman', $user->profile->display_name);
        $this->assertSame('Northgate Utilities', $user->profile->company);
        $this->assertSame('priya@northgate.example', $user->profile->contact_email);
        $this->assertSame($workosEmail, $user->email); // the WorkOS identity is untouched
    }

    public function test_settings_require_a_display_name(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_settings2']);

        $this->actingAs($user)->put('/settings', ['display_name' => ''])
            ->assertRedirect('/settings')
            ->assertSessionHasErrors('display_name');
    }
}
