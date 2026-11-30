<?php

namespace Tests\Feature;

use App\Models\AskRequest;
use App\Models\Curator;
use App\Models\Pick;
use App\Models\Recommendation;
use App\Models\User;
use Tests\TestCase;

class CuratorTest extends TestCase
{
    private function curatorUser(): User
    {
        $user = User::create([
            'workos_user_id' => 'workos_curator',
            'email' => 'dvughn@example.com',
            'name' => "D'Vaughn",
        ]);

        Curator::create(['user_id' => $user->id, 'role' => 'curator']);

        return $user;
    }

    public function test_the_queue_is_curator_only(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_plain',
            'email' => 'plain@example.com',
            'name' => 'Plain user',
        ]);

        $this->actingAs($user)->get('/curator/queue')->assertForbidden();
        $this->actingAs($user)->get('/library')->assertForbidden();
    }

    public function test_the_curator_sees_the_queue_with_the_deterministic_suggestion(): void
    {
        $curator = $this->curatorUser();

        AskRequest::create([
            'user_id' => $curator->id,
            'city' => 'Cincinnati',
            'occasion' => 'Dinner',
            'budget_band' => '$25–50',
            'vibe' => 'Casual',
            'dietary_need' => 'None',
            'time_available' => '1–2 hours',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($curator)->get('/curator/queue');

        $response->assertOk();
        $response->assertSee('Curator queue');
        $response->assertSee('The Old Market');
    }

    public function test_the_curator_answers_a_request_and_the_pick_is_saved(): void
    {
        $curator = $this->curatorUser();
        $asker = User::create([
            'workos_user_id' => 'workos_asker',
            'email' => 'asker@example.com',
            'name' => 'Asker',
        ]);

        $ask = AskRequest::create([
            'user_id' => $asker->id,
            'city' => 'Cincinnati',
            'occasion' => 'Date night',
            'budget_band' => '$50–80',
            'vibe' => 'Romantic',
            'dietary_need' => 'None',
            'time_available' => '2–3 hours',
            'status' => 'pending',
        ]);

        $this->actingAs($curator)->post('/curator/queue/'.$ask->id.'/answer', [
            'pick_name' => "The Rookery",
            'reason' => 'One confident answer for a date.',
            'source_recommendation_id' => 7,
        ])->assertRedirect('/curator/queue');

        $ask->refresh();
        $this->assertSame('answered', $ask->status);
        $this->assertNotNull($ask->answered_at);

        $pick = Pick::where('request_id', $ask->id)->first();
        $this->assertSame('The Rookery', $pick->pick_name);
        $this->assertSame(7, $pick->source_recommendation_id);
        $this->assertSame($curator->curator()->id, $pick->curator_id);

        // The recommendation page shows the curator's answer to the asker.
        $this->actingAs($asker)->get('/asks/'.$ask->id)->assertOk()->assertSee('The Rookery');
    }

    public function test_a_curator_note_is_saved_on_a_request(): void
    {
        $curator = $this->curatorUser();

        $ask = AskRequest::create([
            'user_id' => $curator->id,
            'city' => 'Cincinnati',
            'occasion' => 'Brunch',
            'budget_band' => '$10–25',
            'vibe' => 'Casual',
            'dietary_need' => 'Vegetarian',
            'time_available' => '1–2 hours',
            'status' => 'pending',
        ]);

        $this->actingAs($curator)->post('/curator/queue/'.$ask->id.'/note', [
            'note' => 'Check if they still take walk-ins before 11am.',
        ])->assertRedirect('/curator/queue');

        $this->assertSame('Check if they still take walk-ins before 11am.', $ask->notes->first()->note);
    }

    public function test_a_curator_adds_a_recommendation_and_matching_uses_it(): void
    {
        $curator = $this->curatorUser();

        $this->actingAs($curator)->post('/library', [
            'city' => 'Cincinnati',
            'occasion' => 'Late night',
            'budget_band' => '$25–50',
            'vibe' => 'Quiet',
            'dietary_need' => 'None',
            'pick_name' => 'Added by D\'Vaughn',
            'reason' => 'Added through the library page.',
        ])->assertRedirect('/library');

        $this->actingAs($curator)->get('/library')->assertOk()->assertSee("Added by D'Vaughn");

        $this->assertSame(16, Recommendation::count());
    }

    public function test_a_curator_edits_and_removes_a_recommendation(): void
    {
        $curator = $this->curatorUser();
        $row = Recommendation::first();

        $this->actingAs($curator)->put('/library/'.$row->id, [
            'city' => 'Cincinnati',
            'occasion' => 'Dinner',
            'budget_band' => '$25–50',
            'vibe' => 'Casual',
            'dietary_need' => 'None',
            'pick_name' => 'Renamed pick',
            'reason' => 'Edited by the curator.',
        ])->assertRedirect('/library');

        $this->assertSame('Renamed pick', Recommendation::first()->pick_name);

        $this->actingAs($curator)->delete('/library/'.$row->id)->assertRedirect('/library');
        $this->assertSame(14, Recommendation::count());
    }
}
