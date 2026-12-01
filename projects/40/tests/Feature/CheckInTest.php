<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\CheckIn;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CheckInTest extends TestCase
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


    public function test_check_ins_from_both_partners_are_stored(): void
    {
        $this->seed(DatabaseSeeder::class);
        $couple = $this->signInCouple();

        $this->post('/check-in', [
            'partner' => 'A',
            'day' => Carbon::today()->toDateString(),
            'mood' => 2,
            'stress' => 4,
            'concern' => 'work',
            'need' => 'help with bedtime',
        ])->assertRedirect();

        $this->post('/check-in', [
            'partner' => 'B',
            'day' => Carbon::today()->toDateString(),
            'mood' => 3,
            'stress' => 3,
            'concern' => 'money',
            'need' => 'more time together',
        ])->assertRedirect();

        $this->assertSame(2, CheckIn::where('couple_id', $couple->id)->count());

        $this->get('/check-in')
            ->assertOK()
            ->assertSee('Last 7 days')
            ->assertSee('help with bedtime');
    }

    public function test_check_ins_are_validated_before_they_are_stored(): void
    {
        $this->signInCouple();

        $this->post('/check-in', [
            'partner' => 'C',
            'mood' => 9,
            'stress' => 0,
        ])->assertSessionHasErrors(['partner', 'mood', 'stress']);

        $this->assertSame(0, CheckIn::count());
    }

    public function test_three_days_of_high_stress_triggers_exactly_one_suggested_action(): void
    {
        $this->seed(DatabaseSeeder::class);
        $couple = $this->signInCouple();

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

        $actions = Action::where('couple_id', $couple->id)->get();

        $this->assertSame(
            1,
            $actions->where('action_type', 'Conversation prompt')->count()
        );

        $action = $actions->firstWhere('action_type', 'Conversation prompt');
        $this->assertSame('pending', $action->status);
        $this->assertSame('Ask: "What would make this week easier?" and listen for ten minutes.', $action->action_text);
        $this->assertSame(Carbon::today()->addDays(3)->toDateString(), $action->due_date->toDateString());

        // Submitting again the same day must not stack duplicate suggestions.
        $this->post('/check-in', [
            'partner' => 'A',
            'day' => Carbon::today()->toDateString(),
            'mood' => 1,
            'stress' => 5,
            'concern' => 'work',
            'need' => 'help with bedtime',
        ]);

        $this->assertSame(
            1,
            Action::where('couple_id', $couple->id)->where('action_type', 'Conversation prompt')->count()
        );
    }

    public function test_a_single_high_stress_day_does_not_trigger_the_streak_rule(): void
    {
        $this->seed(DatabaseSeeder::class);
        $couple = $this->signInCouple();

        $this->post('/check-in', [
            'partner' => 'A',
            'day' => Carbon::today()->toDateString(),
            'mood' => 2,
            'stress' => 5,
            'concern' => 'work',
            'need' => 'help with bedtime',
        ]);

        $this->assertSame(
            0,
            Action::where('couple_id', $couple->id)->where('action_type', 'Conversation prompt')->count()
        );
    }
}
