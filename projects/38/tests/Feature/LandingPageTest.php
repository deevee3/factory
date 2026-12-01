<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\HangoverRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public journey: a visitor with no account can read the ledger, the cost
 * rules, and the seeded Marcus sample result.
 */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_the_sample_hangover_result(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        // Marcus seed row: 120 loss + 10 fee + 3 h x 25 + 50 missed = 255, the
        // value the PRD formula produces from the stored rules.
        $response->assertSee('$255.00 hangover cost');
        $response->assertSee('High repeat-loss risk');
        $response->assertSee('24-hour pause + deposit-limit due list');
    }

    public function test_landing_page_shows_the_stored_platform_fees(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Sports betting');
        $response->assertSee('$10.00');
        $response->assertSee('$250 one-time');
    }

    public function test_the_sample_result_matches_the_rules_applied_to_a_real_log(): void
    {
        $marcus = User::where('email', HangoverRules::SAMPLE_USER_EMAIL)->first();

        $this->assertSame(
            HangoverRules::recommendation($marcus->latestLoss(), $marcus),
            '24-hour pause + deposit-limit due list'
        );
    }
}
