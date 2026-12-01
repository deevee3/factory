<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\CheckIn;
use App\Models\Summary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    public function test_export_is_locked_for_free_users(): void
    {
        $this->signInCouple(['plan' => 'free']);

        $this->get('/export')->assertOK()->assertSee('Pilot plan');
        $this->get('/export/csv')->assertForbidden();
    }

    public function test_pilot_users_download_a_csv_of_everything_the_app_stored(): void
    {
        $couple = $this->signInCouple(['plan' => 'pilot']);

        CheckIn::create([
            'couple_id' => $couple->id,
            'partner' => 'A',
            'day' => Carbon::today(),
            'mood' => 2,
            'stress' => 4,
            'concern' => 'work',
            'need' => 'help with bedtime',
        ]);

        Action::create([
            'couple_id' => $couple->id,
            'action_type' => 'Conversation prompt',
            'action_text' => 'Ask: "What would make this week easier?"',
            'priority' => 1,
            'due_date' => Carbon::today(),
            'status' => 'pending',
        ]);

        Summary::create([
            'couple_id' => $couple->id,
            'type' => 'weekly',
            'week_start' => Carbon::today()->startOfWeek(),
            'week_end' => Carbon::today()->endOfWeek(),
            'summary_text' => 'Relationship score: 50.',
            'relationship_score' => 50,
            'stress_score' => 70,
            'mood_score' => 50,
            'conflict_score' => 0,
            'review_status' => 'pending',
        ]);

        $response = $this->get('/export/csv');

        $response->assertOK();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->getContent();

        $this->assertStringContainsString(
            'kind,couple_id,day,partner,mood,stress,concern,need,action_type,action_text,due_date,status,completed_at,reflection,summary_type,week_start,week_end,relationship_score,review_status,summary_text',
            $csv
        );
        $this->assertStringContainsString(
            '"check_in","'.$couple->id.'","'.Carbon::today()->toDateString().'","A","2","4","work","help with bedtime"',
            $csv
        );
        $this->assertStringContainsString('"action"', $csv);
        $this->assertStringContainsString('"Conversation prompt"', $csv);
        $this->assertStringContainsString('"summary"', $csv);
        $this->assertStringContainsString('pending', $csv);
    }
}
