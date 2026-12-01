<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\CheckIn;
use App\Models\Couple;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CoupleProfileTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    public function test_a_signed_in_user_can_create_then_update_the_couple_profile(): void
    {
        $this->signInCouple();

        $this->post('/couple', [
            'partner_a_name' => 'Maya',
            'partner_b_name' => 'Jordan',
            'timezone' => 'America/Los_Angeles',
            'reminder_time' => '21:30',
        ])->assertRedirect('/dashboard');

        $couple = Couple::first();

        $this->assertSame('Maya', $couple->partner_a_name);
        $this->assertSame('Jordan', $couple->partner_b_name);
        $this->assertSame('America/Los_Angeles', $couple->timezone);
        $this->assertSame('21:30', $couple->reminder_time);

        $this->post('/couple', [
            'partner_a_name' => 'Maya',
            'partner_b_name' => 'Jordan',
            'timezone' => 'Europe/Berlin',
            'reminder_time' => '19:00',
        ]);

        $this->assertSame(1, Couple::count());
        $this->assertSame('Europe/Berlin', Couple::first()->timezone);
    }

    public function test_the_couple_profile_page_rejects_a_missing_partner_name(): void
    {
        $this->signInCouple();

        $this->post('/couple', [
            'partner_a_name' => 'Maya',
            'timezone' => 'UTC',
            'reminder_time' => '20:00',
        ])->assertSessionHasErrors('partner_b_name');

        // An incomplete profile is never written.
        $this->assertSame(1, Couple::count());
        $this->assertSame('B', Couple::first()->partner_b_name);
    }

    public function test_the_dashboard_shows_the_profile_the_scores_and_a_suggested_action(): void
    {
        $couple = $this->signInCouple(['plan' => 'pilot']);
        $this->seed(DatabaseSeeder::class);

        // The real path: three days of check-ins, then the dashboard reads the
        // action the rules created.
        foreach ([2, 1, 0] as $offset) {
            $this->post('/check-in', [
                'partner' => 'A',
                'day' => Carbon::today()->subDays($offset)->toDateString(),
                'mood' => 2,
                'stress' => 4,
                'concern' => 'work',
                'need' => 'help with bedtime',
            ]);
        }

        $response = $this->get('/dashboard');

        $response->assertOK();
        $response->assertSee('Relationship score');
        $response->assertSee('Conversation prompt');
        $response->assertSee('Guided weekly check-ins (Pilot)');
    }
}
