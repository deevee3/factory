<?php

namespace Tests\Feature;

use App\Models\FeaturedListing;
use App\Models\User;
use App\Models\UserAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProofCaptureTest extends TestCase
{
    use RefreshDatabase;

    public function test_marking_an_action_done_saves_the_proof_on_the_server(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/complete', [
            'source' => 'action',
            'id' => 1,
            'proof_note' => 'Counted three storefronts on Findlay Street.',
        ])->assertRedirect('/dashboard');

        $entry = UserAction::where('user_id', $user->id)->first();

        $this->assertNotNull($entry);
        $this->assertSame('completed', $entry->status);
        $this->assertSame('Counted three storefronts on Findlay Street.', $entry->proof_note);
        $this->assertSame('timestamp', $entry->proof_type);
        $this->assertNotNull($entry->completed_at);
        $this->assertNotNull($entry->timestamp);
    }

    public function test_the_journal_lists_completed_actions_with_their_proof(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/complete', [
            'source' => 'action',
            'id' => 2,
            'proof_note' => 'The library desk was rough oak.',
        ]);

        $this->actingAs($user)->get('/journal')
            ->assertStatus(200)
            ->assertSee('Touch three objects at a neighborhood library')
            ->assertSee('The library desk was rough oak.');
    }

    public function test_proof_can_be_added_later_from_the_journal(): void
    {
        $user = User::factory()->create();

        $entry = UserAction::create([
            'user_id' => $user->id,
            'action_id' => 3,
            'status' => 'completed',
            'completed_at' => now(),
            'proof_type' => 'photo',
        ]);

        $this->actingAs($user)->post('/journal/'.$entry->id.'/proof', [
            'proof_note' => 'Sketch of the porch on Hyde Park.',
        ])->assertRedirect('/journal');

        $entry->refresh();

        $this->assertSame('note', $entry->proof_type);
        $this->assertSame('Sketch of the porch on Hyde Park.', $entry->proof_note);
    }

    public function test_an_uploaded_proof_photo_is_stored_and_only_the_owner_can_read_it(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $photoPath = sys_get_temp_dir().'/handmade-cincinnati-proof.png';
        file_put_contents($photoPath, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        $this->actingAs($owner)->post('/dashboard/complete', [
            'source' => 'featured',
            'id' => FeaturedListing::activeNow()->first()->id,
            'proof_note' => 'Coffee, standing, watching Walnut Street.',
            'proof_photo' => new \Illuminate\Http\UploadedFile($photoPath, 'proof.png', 'image/png', null, true),
        ])->assertRedirect('/dashboard');

        $entry = UserAction::where('user_id', $owner->id)->first();

        $this->assertNotNull($entry->proof_photo_path);
        $this->assertStringStartsWith('proofs/', $entry->proof_photo_path);

        $this->actingAs($owner)->get('/journal/'.$entry->id.'/photo')->assertStatus(200);
        $this->actingAs($other)->get('/journal/'.$entry->id.'/photo')->assertStatus(404);
    }

    public function test_settings_save_the_default_neighborhood_and_goal(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/settings', [
            'name' => 'D’Vaughn',
            'email' => 'dvaughn@example.com',
            'default_neighborhood' => 'Clifton',
            'default_goal' => 'repair',
        ])->assertRedirect('/settings');

        $user->refresh();

        $this->assertSame('Clifton', $user->default_neighborhood);
        $this->assertSame('repair', $user->default_goal);

        // The paid featured listing outranks everything else while it is live,
        // so it is retired here to see the saved defaults at work.
        FeaturedListing::activeNow()->first()->update(['status' => 'inactive']);

        // The saved defaults drive the dashboard without query parameters.
        $next = $this->actingAs($user)->get('/dashboard/next')->json();
        $this->assertSame('action', $next['source']);
        $this->assertSame(4, $next['id']);
    }
}
