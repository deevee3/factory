<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Conflict;
use App\Models\Summary;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Fixed clock: the week window and the day offsets below then
        // have one deterministic answer.
        Carbon::setTestNow(Carbon::parse('2026-12-03 12:00:00 UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }


    private function seedCheckIns(int $coupleId): void
    {
        // The keyword map has to exist for the conflict score to mean anything.
        $this->seed(DatabaseSeeder::class);

        foreach ([2, 1, 0] as $offset) {
            CheckIn::create([
                'couple_id' => $coupleId,
                'partner' => 'A',
                'day' => Carbon::today()->subDays($offset),
                'mood' => 2,
                'stress' => 4,
                'concern' => 'work',
                'need' => 'help with bedtime',
            ]);

            CheckIn::create([
                'couple_id' => $coupleId,
                'partner' => 'B',
                'day' => Carbon::today()->subDays($offset),
                'mood' => 3,
                'stress' => 3,
                'concern' => 'money',
                'need' => 'more time together',
            ]);
        }

        Conflict::create([
            'couple_id' => $coupleId,
            'issue_text' => 'You never help with the kids.',
        ]);
    }

    public function test_the_weekly_summary_is_stored_with_the_prd_scores(): void
    {
        $couple = $this->signInCouple();
        $this->seedCheckIns($couple->id);

        $response = $this->get('/summary/weekly');

        $response->assertOK();
        $response->assertSee('Copy summary');

        $summary = Summary::firstWhere('couple_id', $couple->id);

        $this->assertNotNull($summary);
        $this->assertSame('weekly', $summary->type);
        $this->assertSame('pending', $summary->review_status);
        $this->assertSame(86, $summary->relationship_score); // average of 72 (stress), 90 (mood), 95 (one keyword hit)
        $this->assertSame(72, $summary->stress_score);
        $this->assertSame(90, $summary->mood_score);
        $this->assertSame(95, $summary->conflict_score);

        // The stored text contains the summary the user copies into the call.
        $this->assertStringContainsString('Relationship score: 86', $summary->summary_text);
        $this->assertStringContainsString('Check-ins: 6', $summary->summary_text);
        $this->assertStringContainsString('Conflicts: 1', $summary->summary_text);

        // Revisiting the page refreshes the same week instead of adding rows.
        $this->get('/summary/weekly');
        $this->assertSame(1, Summary::where('couple_id', $couple->id)->count());
    }

    public function test_the_monthly_summary_is_locked_for_free_users(): void
    {
        $couple = $this->signInCouple(['plan' => 'free']);
        $this->seedCheckIns($couple->id);

        $this->get('/summary/monthly')
            ->assertOK()
            ->assertSee('Monthly summary — Pilot plan');

        $this->assertSame(0, Summary::where('couple_id', $couple->id)->where('type', 'monthly')->count());
    }

    public function test_pilot_users_get_a_monthly_summary_waiting_for_review(): void
    {
        $couple = $this->signInCouple(['plan' => 'pilot']);
        $this->seedCheckIns($couple->id);

        $this->get('/summary/monthly')
            ->assertOK()
            ->assertSee('Waiting for review');

        $summary = Summary::firstWhere('couple_id', $couple->id);

        $this->assertSame('monthly', $summary->type);
        $this->assertSame('pending', $summary->review_status);
        $this->assertNull($summary->reviewed_by);
    }

    public function test_the_seeded_pilot_couple_produces_the_prd_week_one_numbers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $couple = \App\Models\Couple::firstWhere('partner_a_name', 'Maya');
        $summary = \App\Services\RuleEngine::weeklySummary($couple);

        $this->assertSame(82, $summary->relationship_score); // three seeded keyword hits: never, ignored, unfair
        $this->assertSame(72, $summary->stress_score);
        $this->assertSame(90, $summary->mood_score);
        $this->assertSame(85, $summary->conflict_score);
        $this->assertStringContainsString('Check-ins: 6', $summary->summary_text);
    }
}
