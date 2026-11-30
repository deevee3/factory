<?php

namespace Tests\Unit;

use App\Models\AuditSample;
use App\Models\AuditTask;
use App\Services\AuditScoring;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditScoringTest extends TestCase
{
    use RefreshDatabase;
    /**
     * The PRD rule, applied to the PRD seed week: 4 theater + 1 unclear + 2
     * real = (4*1 + 0.5 + 0) / 7 * 100 = 64.3.
     */
    public function test_fake_work_score_follows_the_prd_rule(): void
    {
        $tasks = collect([
            new AuditTask(['category' => 'theater']),
            new AuditTask(['category' => 'theater']),
            new AuditTask(['category' => 'theater']),
            new AuditTask(['category' => 'theater']),
            new AuditTask(['category' => 'unclear']),
            new AuditTask(['category' => 'real']),
            new AuditTask(['category' => 'real']),
        ]);

        $this->assertSame(64.3, AuditScoring::fakeWorkScore($tasks));
    }

    public function test_category_scores_are_real_zero_theater_one_unclear_half(): void
    {
        $this->assertSame(0.0, AuditScoring::scoreFor('real'));
        $this->assertSame(1.0, AuditScoring::scoreFor('theater'));
        $this->assertSame(0.5, AuditScoring::scoreFor('unclear'));
    }

    public function test_an_empty_audit_scores_zero_instead_of_dividing_by_zero(): void
    {
        $this->assertSame(0.0, AuditScoring::fakeWorkScore(collect()));
    }

    /**
     * Keyword rules: the first matching rule by priority wins, so "dashboard
     * metrics" matches dashboard theater (priority 3) and not metrics theater
     * (priority 7).
     */
    public function test_keyword_rules_pick_the_first_matching_row_by_priority(): void
    {
        $this->assertSame('status theater', AuditScoring::patternFor('Send weekly status update to leadership'));
        $this->assertSame('meeting theater', AuditScoring::patternFor('Attend alignment meeting'));
        $this->assertSame('dashboard theater', AuditScoring::patternFor('Update dashboard metrics'));
        $this->assertSame('email theater', AuditScoring::patternFor('Email chain about ticket'));
        $this->assertSame('visibility theater', AuditScoring::patternFor('Build visibility deck for leadership'));
        $this->assertSame('approval theater', AuditScoring::patternFor('Review approval workflow'));
        $this->assertSame('metrics theater', AuditScoring::patternFor('Update the metrics spreadsheet'));
        $this->assertNull(AuditScoring::patternFor('Build customer churn dashboard'));
    }

    /**
     * Top patterns are ordered by count, ties broken by keyword priority.
     */
    public function test_top_patterns_are_ordered_by_count_then_priority(): void
    {
        $tasks = collect([
            new AuditTask(['category' => 'theater', 'pattern' => 'email theater']),
            new AuditTask(['category' => 'theater', 'pattern' => 'email theater']),
            new AuditTask(['category' => 'theater', 'pattern' => 'status theater']),
            new AuditTask(['category' => 'real', 'pattern' => null]),
        ]);

        $this->assertSame(['email theater', 'status theater'], AuditScoring::topPatterns($tasks));
    }

    /**
     * The shipped seed rows are the PRD's sample week, and scoring them live
     * reproduces the PRD's sample output (the PRD's printed "45.7%" does not
     * match its own rule applied to its own seed rows; 64.3% does).
     */
    public function test_seed_sample_rows_score_and_map_to_the_prd_deliverable(): void
    {
        $samples = AuditSample::ordered();

        $this->assertCount(7, $samples);
        $this->assertSame(64.3, AuditScoring::fakeWorkScore($samples));
        $this->assertSame(
            ['status theater', 'meeting theater', 'dashboard theater'],
            AuditScoring::topPatterns($samples)
        );
    }
}
