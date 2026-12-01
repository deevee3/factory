<?php

namespace Tests\Feature;

use App\Models\ContentType;
use App\Models\FocusSession;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionFlowTest extends TestCase
{
    use RefreshDatabase;

    private function movie(): ContentType
    {
        return ContentType::where('name', 'Movie')->first();
    }

    public function test_starting_a_session_stores_it_and_renders_the_timer_page(): void
    {
        $user = $this->signIn();

        $response = $this->post('/sessions', [
            'content_type_id' => $this->movie()->id,
            'duration_minutes' => 30,
        ]);

        $session = FocusSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session, 'The session is stored in the shared database.');
        $this->assertSame(1800, $session->duration_seconds);
        $this->assertNull($session->ended_at);
        $this->assertSame(0, $session->distraction_count);

        $this->get(route('sessions.show', $session))->assertOK()->assertSee('Log a distraction');
    }

    public function test_blank_length_uses_the_seeded_default_for_the_content_type(): void
    {
        $user = $this->signIn();

        $this->post('/sessions', ['content_type_id' => $this->movie()->id]);

        $this->assertSame(120 * 60, FocusSession::where('user_id', $user->id)->first()->duration_seconds);
    }

    public function test_a_new_content_type_is_stored_when_the_user_invents_one(): void
    {
        $user = $this->signIn();

        $this->post('/sessions', ['new_content_type' => 'Newsletter', 'duration_minutes' => 20]);

        $session = FocusSession::where('user_id', $user->id)->first();
        $this->assertSame('Newsletter', $session->contentTypeName());
        $this->assertSame(1200, $session->duration_seconds);
    }

    public function test_each_distraction_click_stores_one_count(): void
    {
        $user = $this->signIn();

        $this->post('/sessions', ['content_type_id' => $this->movie()->id, 'duration_minutes' => 25]);
        $session = FocusSession::where('user_id', $user->id)->first();

        $this->post(route('sessions.distraction', $session));
        $this->post(route('sessions.distraction', $session));

        $this->assertSame(2, $session->fresh()->distraction_count);
        $this->get(route('sessions.show', $session))->assertOK()->assertSee('2 logged so far');
    }

    public function test_ending_a_session_stores_elapsed_time_and_the_rule_based_reflection(): void
    {
        $user = $this->signIn();

        $this->post('/sessions', ['content_type_id' => $this->movie()->id, 'duration_minutes' => 25]);
        $session = FocusSession::where('user_id', $user->id)->first();

        // Ten minutes of real attention, then the session ends.
        Carbon::setTestNow(Carbon::now()->addMinutes(10));
        $this->post(route('sessions.end', $session));

        $session = $session->fresh();
        $this->assertTrue($session->completed);
        $this->assertNotNull($session->ended_at);
        $this->assertSame(600, $session->elapsed_seconds);
        $this->assertSame('You stayed present.', $session->reflection);
    }

    public function test_reflection_matches_the_distraction_count_against_the_stored_rules(): void
    {
        $cases = [
            [0, 'You stayed present.'],
            [2, 'You noticed drift and kept going.'],
            [5, 'You logged drift; next session: 25 min.'],
        ];

        foreach ($cases as [$distractions, $expected]) {
            $user = $this->signIn();

            $this->post('/sessions', ['content_type_id' => $this->movie()->id, 'duration_minutes' => 25]);
            $session = FocusSession::where('user_id', $user->id)->first();

            for ($i = 0; $i < $distractions; $i++) {
                $this->post(route('sessions.distraction', $session));
            }

            $this->post(route('sessions.end', $session));

            $session = $session->fresh();
            $this->assertSame($distractions, $session->distraction_count);
            $this->assertSame($expected, $session->reflection);
        }
    }

    public function test_ending_twice_does_not_overwrite_the_stored_reflection(): void
    {
        $user = $this->signIn();

        $this->post('/sessions', ['content_type_id' => $this->movie()->id, 'duration_minutes' => 25]);
        $session = FocusSession::where('user_id', $user->id)->first();
        $this->post(route('sessions.distraction', $session));
        $this->post(route('sessions.end', $session));

        $first = $session->fresh();
        $this->post(route('sessions.end', $session));

        $this->assertSame($first->reflection, $session->fresh()->reflection);
        $this->assertTrue($first->ended_at->toIso8601String() === $session->fresh()->ended_at->toIso8601String());
    }

    public function test_the_dashboard_shows_the_saved_session_after_a_reload(): void
    {
        $user = $this->signIn();

        $this->post('/sessions', ['content_type_id' => $this->movie()->id, 'duration_minutes' => 25]);
        $this->post(route('sessions.distraction', FocusSession::where('user_id', $user->id)->first()));

        $response = $this->get('/dashboard');

        $response->assertOK();
        $response->assertSee('Current focus target');
        $response->assertSee('Movie');
        $response->assertSee('1 distraction(s) logged');
    }

    public function test_one_user_cannot_open_another_user_session(): void
    {
        $owner = $this->signIn();
        $this->post('/sessions', ['content_type_id' => $this->movie()->id, 'duration_minutes' => 25]);
        $session = FocusSession::where('user_id', $owner->id)->first();

        $other = $this->signIn();

        $this->get(route('sessions.show', $session))->assertNotFound();
        $this->post(route('sessions.distraction', $session))->assertNotFound();
    }
}
