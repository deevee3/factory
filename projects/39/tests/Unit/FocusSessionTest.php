<?php

namespace Tests\Unit;

use App\Models\FocusSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FocusSessionTest extends TestCase
{
    use RefreshDatabase;

    public function makeSession(array $attributes): FocusSession
    {
        $user = User::create([
            'workos_user_id' => 'unit_'.uniqid(),
            'email' => 'unit'.uniqid().'@example.com',
            'name' => 'Unit',
        ]);

        return FocusSession::create(array_merge([
            'user_id' => $user->id,
            'content_type_id' => 1,
            'started_at' => Carbon::now(),
        ], $attributes));
    }

    public function test_elapsed_time_for_an_open_session_is_the_time_since_it_started(): void
    {
        $session = $this->makeSession([
            'duration_seconds' => 1200,
            'started_at' => Carbon::now()->subMinutes(10),
        ]);

        $this->assertSame(600, $session->elapsedSeconds());
    }

    public function test_elapsed_time_never_exceeds_the_target(): void
    {
        $session = $this->makeSession([
            'duration_seconds' => 1200,
            'started_at' => Carbon::now()->subHours(2),
        ]);

        $this->assertSame(1200, $session->elapsedSeconds());
    }

    public function test_a_completed_session_keeps_the_elapsed_time_it_was_saved_with(): void
    {
        $session = $this->makeSession([
            'duration_seconds' => 1500,
            'elapsed_seconds' => 900,
            'completed' => true,
            'started_at' => Carbon::now()->subHours(5),
            'ended_at' => Carbon::now(),
        ]);

        $this->assertSame(900, $session->elapsedSeconds());
    }

    public function test_a_zero_target_cannot_divide_by_zero(): void
    {
        $session = $this->makeSession([
            'duration_seconds' => 0,
            'started_at' => Carbon::now()->subMinutes(5),
        ]);

        $this->assertSame(0, $session->progressPercent());
    }

    public function test_a_session_is_open_until_it_is_marked_completed(): void
    {
        $open = $this->makeSession(['duration_seconds' => 600]);
        $done = $this->makeSession(['duration_seconds' => 600, 'completed' => true, 'elapsed_seconds' => 300]);

        $this->assertTrue($open->isOpen());
        $this->assertFalse($done->isOpen());
    }
}
