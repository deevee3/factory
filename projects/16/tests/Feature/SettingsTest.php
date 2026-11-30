<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    public function test_a_fisherman_updates_their_co_op_name_and_season_dates(): void
    {
        $user = User::factory()->create(['workos_id' => 'settings_'.uniqid()]);

        $response = $this->actingAs($user)->put('/settings', [
            'display_name' => 'Captain Ada',
            'co_op_name' => 'Harborview Co-op',
            'season_start' => '2026-05-01',
            'season_end' => '2026-10-01',
        ]);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('status');

        $profile = $user->profile->refresh();

        $this->assertSame('Harborview Co-op', $profile->co_op_name);
        $this->assertSame('2026-05-01', $profile->season_start->toDateString());
        $this->assertSame('2026-10-01', $profile->season_end->toDateString());
        $this->assertSame('Captain Ada', $user->refresh()->display_name);

        // The WorkOS (Albert Pass) email is shown read-only on the page.
        $this->actingAs($user)->get('/settings')
            ->assertOk()
            ->assertSee('Harborview Co-op')
            ->assertSee($user->email);
    }

    public function test_a_season_that_ends_before_it_starts_is_rejected_with_an_error(): void
    {
        $user = User::factory()->create(['workos_id' => 'settings_'.uniqid()]);

        $response = $this->actingAs($user)->put('/settings', [
            'display_name' => 'Captain Ada',
            'co_op_name' => 'Harborview Co-op',
            'season_start' => '2026-10-01',
            'season_end' => '2026-05-01',
        ]);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('error');

        $this->assertSame('Harbor Lobster Co-op', $user->profile->refresh()->co_op_name);
    }

    public function test_a_missing_co_op_name_is_rejected(): void
    {
        $user = User::factory()->create(['workos_id' => 'settings_'.uniqid()]);

        $response = $this->actingAs($user)->put('/settings', [
            'display_name' => 'Captain Ada',
            'co_op_name' => '',
        ]);

        $response->assertSessionHas('errors');
        $this->assertSame('Harbor Lobster Co-op', $user->profile->refresh()->co_op_name);
    }

    public function test_the_settings_page_shows_the_plan_status_read_only(): void
    {
        $user = User::factory()->create(['workos_id' => 'settings_'.uniqid()]);

        $this->actingAs($user)->get('/settings')
            ->assertOk()
            ->assertSee('Status: <strong>free</strong>', false);
    }
}
