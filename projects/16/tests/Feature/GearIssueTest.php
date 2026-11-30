<?php

namespace Tests\Feature;

use App\Models\GearIssue;
use App\Models\Trip;
use App\Models\User;
use Tests\TestCase;

class GearIssueTest extends TestCase
{
    protected function tripWithGearIssue(): Trip
    {
        $user = User::factory()->create(['workos_id' => 'gear_'.uniqid()]);

        $trip = Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-06-21',
            'location' => 'Harbor B',
            'weather' => 'rain_wind',
            'catch_count' => 8,
            'gear_issue_type' => 'trap_leak',
            'market_price' => 7,
        ]);

        GearIssue::create([
            'trip_id' => $trip->id,
            'issue_type' => 'trap_leak',
            'severity' => 'high',
            'notes' => 'Open gear issue on this trip.',
        ]);

        return $trip;
    }

    public function test_a_gear_issue_logged_from_the_page_creates_a_row_and_refreshes_recommendations(): void
    {
        $trip = $this->tripWithGearIssue();
        GearIssue::where('trip_id', $trip->id)->delete();

        $response = $this->actingAs($trip->user)->post('/gear-issues', [
            'trip_id' => $trip->id,
            'issue_type' => 'trap_leak',
            'severity' => 'high',
            'notes' => 'Snapped the net rope.',
        ]);

        $response->assertRedirect('/gear-issues');
        $response->assertSessionHas('status');

        $this->assertSame(1, GearIssue::where('trip_id', $trip->id)->count());

        $first = $trip->recommendations()->orderBy('id')->first();
        $this->assertSame('Fix trap before next trip; delay sale', $first->recommendation_text);
    }

    public function test_marking_a_gear_issue_fixed_updates_the_row_and_stops_the_gear_call(): void
    {
        $trip = $this->tripWithGearIssue();
        $issue = GearIssue::where('trip_id', $trip->id)->first();

        $this->assertTrue($issue->isOpen());

        $response = $this->actingAs($trip->user)->post('/gear-issues/'.$issue->id.'/fix');

        $response->assertRedirect('/gear-issues');
        $issue->refresh();

        $this->assertFalse($issue->isOpen());
        $this->assertNotNull($issue->fixed_at);

        $this->actingAs($trip->user)->get('/gear-issues')->assertOk()->assertSee('fixed');
    }

    public function test_a_fisherman_cannot_fix_another_fisherman_s_gear_issue(): void
    {
        $trip = $this->tripWithGearIssue();
        $issue = GearIssue::where('trip_id', $trip->id)->first();
        $intruder = User::factory()->create(['workos_id' => 'intruder_'.uniqid()]);

        $this->actingAs($intruder)->post('/gear-issues/'.$issue->id.'/fix')->assertForbidden();
        $this->assertTrue($issue->refresh()->isOpen());
    }

    public function test_the_gear_page_lists_only_the_signed_in_fisherman_s_issues(): void
    {
        $trip = $this->tripWithGearIssue();
        $other = User::factory()->create(['workos_id' => 'other_'.uniqid()]);

        $response = $this->actingAs($other)->get('/gear-issues');

        $response->assertOk();
        $response->assertSee('No gear issues logged');
    }
}
