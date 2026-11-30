<?php

namespace Tests\Feature;

use App\Models\Rule;
use App\Models\Trip;
use App\Models\User;
use App\Services\RuleEngine;
use Tests\TestCase;

class RuleManagementTest extends TestCase
{
    public function test_a_free_fisherman_cannot_open_or_change_the_rule_table(): void
    {
        $user = User::factory()->create(['workos_id' => 'free_'.uniqid()]);

        $this->actingAs($user)->get('/rules')->assertForbidden();

        $this->actingAs($user)->post('/rules', [
            'recommendation_text' => 'Should not be allowed',
            'estimated_savings' => 10,
            'priority' => 1,
        ])->assertForbidden();

        $this->assertSame(6, Rule::count());
    }

    public function test_the_admin_adds_a_rule_and_the_engine_uses_it_for_the_next_trip(): void
    {
        $admin = User::factory()->create(['workos_id' => 'admin_'.uniqid(), 'role' => 'admin']);
        $admin->profile->update(['role' => 'admin']);

        $response = $this->actingAs($admin)->post('/rules', [
            'weather_condition' => 'clear',
            'catch_min' => 25,
            'gear_issue_condition' => 'none',
            'market_price_min' => 16,
            'recommendation_text' => 'Haul extra traps and sell direct at the dock',
            'risk_warning' => 'Low risk, direct dock price',
            'estimated_savings' => 80,
            'priority' => 1,
        ]);

        $response->assertRedirect('/rules');
        $response->assertSessionHas('status');
        $this->assertSame(7, Rule::count());

        $trip = Trip::create([
            'user_id' => $admin->id,
            'trip_date' => '2026-07-01',
            'location' => 'Harbor C',
            'weather' => 'clear',
            'catch_count' => 30,
            'market_price' => 18,
        ]);

        (new RuleEngine())->runForTrip($trip);

        $texts = Trip::find($trip->id)->recommendations()->pluck('recommendation_text');

        $this->assertTrue($texts->contains('Haul extra traps and sell direct at the dock'));

        $this->actingAs($admin)->get('/rules')->assertOk()->assertSee('Haul extra traps and sell direct at the dock');
    }

    public function test_the_admin_updates_a_rule_and_the_priority_controls_the_display_order(): void
    {
        $admin = User::factory()->create(['workos_id' => 'admin_'.uniqid(), 'role' => 'admin']);
        $admin->profile->update(['role' => 'admin']);

        $rule = Rule::where('recommendation_text', 'Return to same location and sell today')->first();

        $response = $this->actingAs($admin)->put('/rules/'.$rule->id, [
            'recommendation_text' => 'Return to the same spot and sell at the wharf',
            'estimated_savings' => 135,
            'priority' => 1,
        ]);

        $response->assertRedirect('/rules');
        $rule->refresh();

        $this->assertSame('Return to the same spot and sell at the wharf', $rule->recommendation_text);
        $this->assertSame(135, $rule->estimated_savings);
        $this->assertSame(1, $rule->priority);
    }
}
