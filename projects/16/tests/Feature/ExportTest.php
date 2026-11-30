<?php

namespace Tests\Feature;

use App\Models\ExportRecord;
use App\Models\Trip;
use App\Models\User;
use App\Services\RuleEngine;
use Tests\TestCase;

class ExportTest extends TestCase
{
    protected function fishermanWithSeason(bool $paid): User
    {
        $user = User::factory()->create(['workos_id' => 'export_'.uniqid()]);

        $user->profile->update([
            'plan_status' => $paid ? 'paid' : 'free',
            'season_start' => '2026-06-01',
            'season_end' => '2026-09-30',
        ]);

        $trip = Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-06-18',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 21,
            'gear_issue_type' => 'trap_leak',
            'market_price' => 14,
            'outcome' => 'saved',
        ]);

        (new RuleEngine())->runForTrip($trip);

        return $user;
    }

    public function test_a_free_fisherman_is_sent_back_with_an_upgrade_prompt(): void
    {
        $user = $this->fishermanWithSeason(false);

        $page = $this->actingAs($user)->get('/export');
        $page->assertOk();
        $page->assertSee('Export is a paid feature');

        $response = $this->actingAs($user)->get('/export/csv');

        $response->assertRedirect('/export');
        $response->assertSessionHas('error');
        $this->assertSame(0, ExportRecord::count());
    }

    public function test_a_paying_fisherman_downloads_the_season_csv_and_the_download_is_recorded(): void
    {
        $user = $this->fishermanWithSeason(true);

        $response = $this->actingAs($user)->get('/export/csv');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->getContent();

        $this->assertStringContainsString('trip_date,location,weather,catch_count,gear_issue,market_price_per_lb,outcome,recommendation,risk_warning,estimated_savings,gear_issue_fixed', $csv);
        $this->assertStringContainsString('"2026-06-18","Harbor A","Clear","21","Trap leak","14","saved","Fix trap before next trip; delay sale"', $csv);
        $this->assertStringContainsString('Season total estimated savings', $csv);

        $record = ExportRecord::where('user_id', $user->id)->first();

        $this->assertNotNull($record);
        $this->assertSame('dock-decision-2026-06.csv', $record->file_name);
        $this->assertSame('Season 2026–2026', $record->season);
        $this->assertSame(1, $record->download_count);
    }

    public function test_a_month_filter_names_the_file_and_still_uses_the_stored_season(): void
    {
        $user = $this->fishermanWithSeason(true);

        $response = $this->actingAs($user)->get('/export/csv?month=2026-06');

        $response->assertOk();
        $this->assertSame('dock-decision-2026-06.csv', ExportRecord::where('user_id', $user->id)->first()->file_name);
    }
}
