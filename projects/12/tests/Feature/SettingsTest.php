<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Services\SpendRequestService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_shows_the_account_and_the_card_limits(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_settings']);
        Team::forUser($user);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSee('Team & account');
        $response->assertSee('AGENT-001');
        $response->assertSee('Create a card');
        $response->assertSee('WorkOS');
    }

    public function test_a_team_can_be_renamed_and_a_card_created_and_reconfigured(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_settings_edit']);
        $team = Team::forUser($user);

        $this->actingAs($user)->post('/settings/team', ['name' => 'Night Shift Agents'])->assertRedirect('/settings');
        $this->assertSame('Night Shift Agents', $team->fresh()->name);

        $this->actingAs($user)->post('/settings/cards', [
            'card_id' => 'AGENT-002',
            'name' => 'Research card',
            'monthly_budget' => 800,
            'daily_limit' => 300,
            'max_amount' => 150,
        ])->assertRedirect('/settings');

        $card = $team->cards()->where('card_id', 'AGENT-002')->first();
        $this->assertSame(800.0, $card->remaining_budget);
        $this->assertSame(300.0, $card->daily_limit);

        $this->actingAs($user)->post('/settings/cards/'.$card->id, [
            'remaining_budget' => 120,
            'monthly_budget' => 800,
            'daily_limit' => 50,
            'max_amount' => 40,
            'status' => 'suspended',
        ])->assertRedirect('/settings');

        $card->refresh();
        $this->assertSame(120.0, $card->remaining_budget);
        $this->assertSame('suspended', $card->status);

        // A suspended card is not usable for a request at all.
        $result = (new SpendRequestService())->submit($team, [
            'amount' => 10,
            'merchant' => 'GitHub Copilot',
            'merchant_category' => 'software',
            'card_id' => 'AGENT-002',
        ], 'web');
        $this->assertFalse($result['ok']);
        $this->assertSame(404, $result['status']);

        $actions = $team->auditEvents()->pluck('action')->all();
        $this->assertContains('team_renamed: Night Shift Agents', $actions);
        $this->assertContains('card_created: AGENT-002 with budget $800', $actions);
        $this->assertSame(1, $team->auditEvents()->where('action', 'like', 'card_updated: AGENT-002%')->count());
    }

    public function test_duplicate_card_ids_are_rejected(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_settings_dup']);
        $team = Team::forUser($user);

        $response = $this->actingAs($user)->post('/settings/cards', [
            'card_id' => 'AGENT-001',
            'name' => 'Duplicate',
            'monthly_budget' => 100,
            'daily_limit' => 50,
            'max_amount' => 25,
        ]);

        $response->assertRedirect('/settings');
        $this->assertStringContainsString('already exists for this team', session('error'));
        $this->assertSame(1, $team->cards()->count());
    }

    public function test_settings_cannot_touch_another_team(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_settings_owner']);
        $team = Team::forUser($user);
        $card = $team->cards()->first();

        $other = User::factory()->create(['workos_id' => 'user_settings_intruder']);
        Team::forUser($other);

        // The intruder can only ever touch their own team.
        $this->actingAs($other)->post('/settings/team', ['name' => 'Intruder\'s team'])->assertRedirect('/settings');
        $this->actingAs($other)->post('/settings/cards/'.$card->id, ['remaining_budget' => 9999])->assertForbidden();

        $this->assertSame($user->display_name.' team', $team->fresh()->name);
        $this->assertSame(500.0, $card->fresh()->remaining_budget);
        $this->assertSame('Intruder\'s team', $other->team->fresh()->name);
    }
}
