<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    public function test_a_signed_in_fisherman_can_request_a_quarterly_review(): void
    {
        $user = User::factory()->create(['workos_id' => 'reviewer_'.uniqid()]);

        $response = $this->actingAs($user)->post('/reviews');

        $response->assertRedirect('/reviews');
        $response->assertSessionHas('status');

        $review = Review::where('user_id', $user->id)->first();

        $this->assertNotNull($review);
        $this->assertSame('open', $review->status);
        $this->assertNull($review->owner_note);

        $this->actingAs($user)->get('/reviews')->assertOk()->assertSee('Request a quarterly review');
    }

    public function test_only_the_project_owner_admin_can_add_a_review_note(): void
    {
        $user = User::factory()->create(['workos_id' => 'reviewer_'.uniqid()]);
        $this->actingAs($user)->post('/reviews');

        $review = Review::first();

        $response = $this->actingAs($user)->post('/reviews/note', [
            'review_id' => $review->id,
            'owner_note' => 'Fix the trap lids before July.',
        ]);

        $response->assertForbidden();
        $this->assertNull($review->refresh()->owner_note);
    }

    public function test_the_owner_note_is_saved_and_the_fisherman_sees_it_in_the_season_logbook(): void
    {
        $user = User::factory()->create(['workos_id' => 'reviewer_'.uniqid()]);
        $admin = User::factory()->create(['workos_id' => 'owner_'.uniqid(), 'role' => 'admin']);
        $admin->profile->update(['role' => 'admin']);

        $trip = Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-06-11',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 18,
            'market_price' => 13,
        ]);

        $this->actingAs($user)->post('/reviews');

        $response = $this->actingAs($admin)->post('/reviews/note', [
            'review_id' => Review::first()->id,
            'owner_note' => 'Your trap leak saved you $150 this quarter.',
            'status' => 'completed',
        ]);

        $response->assertRedirect('/reviews');

        $review = Review::first();
        $this->assertSame('completed', $review->status);
        $this->assertNotNull($review->reviewed_at);

        $this->actingAs($user)->get('/reviews')->assertOk()->assertSee('Your trap leak saved you $150 this quarter.');
        $this->actingAs($user)->get('/logbook')->assertOk()->assertSee('Co-op review notes');
        $this->assertNotNull($trip->id);
    }
}
