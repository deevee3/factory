<?php

namespace Tests\Feature;

use App\Models\ContentType;
use App\Models\FocusSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function createFocusSession(int $contentTypeId, int $minutes): FocusSession
    {
        $this->post('/sessions', [
            'content_type_id' => $contentTypeId,
            'duration_minutes' => $minutes,
        ]);

        return FocusSession::latest('id')->first();
    }

    public function test_history_lists_every_saved_session_for_the_signed_in_user(): void
    {
        $user = $this->signIn();

        $this->createFocusSession(ContentType::where('name', 'Movie')->first()->id, 25);
        $this->createFocusSession(ContentType::where('name', 'Book chapter')->first()->id, 15);

        // A session belonging to somebody else must not appear.
        $other = User::create(['workos_user_id' => 'user_other', 'email' => 'other@example.com', 'name' => 'Other']);
        FocusSession::create([
            'user_id' => $other->id,
            'content_type_id' => 1,
            'duration_seconds' => 600,
            'started_at' => now(),
        ]);

        $response = $this->get('/history');

        $response->assertOK();
        $response->assertSee('Movie');
        $response->assertSee('Book chapter');
        $response->assertSee('2 session(s) saved');
    }

    public function test_history_can_be_filtered_by_content_type(): void
    {
        $this->signIn();

        $this->createFocusSession(ContentType::where('name', 'Movie')->first()->id, 25);
        $this->createFocusSession(ContentType::where('name', 'Podcast')->first()->id, 45);

        $response = $this->get('/history?content_type='.ContentType::where('name', 'Podcast')->first()->id);

        $response->assertOK();
        $response->assertSee('Podcast');
        $response->assertSee('1 session(s) saved');
    }

    public function test_a_session_can_be_deleted_and_disappears_after_reload(): void
    {
        $user = $this->signIn();
        $session = $this->createFocusSession(ContentType::where('name', 'Movie')->first()->id, 25);

        $this->delete(route('history.delete', $session))->assertRedirect('/history');

        $this->assertNull(FocusSession::find($session->id));
        $this->get('/history')->assertOK()->assertSee('No sessions match');
    }

    public function test_csv_export_is_part_of_the_pack_and_tells_free_users_so(): void
    {
        $this->signIn();

        $response = $this->get('/history/export');

        $response->assertRedirect('/pack');
        $this->assertStringContainsString('pack', session('error'));
    }

    public function test_pack_owners_get_a_csv_of_their_saved_sessions(): void
    {
        $user = $this->signIn();
        $session = $this->createFocusSession(ContentType::where('name', 'Book chapter')->first()->id, 25);
        $this->post(route('sessions.distraction', $session));
        $this->post(route('sessions.distraction', $session));
        $this->post(route('sessions.end', $session));

        $this->buyPack($user);

        $response = $this->get('/history/export');

        $response->assertOK();
        $response->assertHeader('Content-Type', 'text/csv; charset=utf-8');
        $body = $response->getContent();
        $this->assertStringContainsString('"id","content_type","duration_seconds","elapsed_seconds","distraction_count","completed","reflection","started_at","ended_at","pack_item"', $body);
        $this->assertStringContainsString('"Book chapter"', $body);
        $this->assertStringContainsString('"2"', $body);
        $this->assertStringContainsString('"yes"', $body);
        $this->assertStringContainsString('"You noticed drift and kept going."', $body);
    }
}
