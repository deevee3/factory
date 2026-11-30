<?php

namespace Tests\Feature;

use App\Models\FeaturedListing;
use App\Models\User;
use App\Models\UserAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NextActionRuleTest extends TestCase
{
    use RefreshDatabase;

    private function next(User $user, ?string $neighborhood = null, ?string $goal = null): array
    {
        $query = [];
        if ($neighborhood !== null) {
            $query['neighborhood'] = $neighborhood;
        }
        if ($goal !== null) {
            $query['goal'] = $goal;
        }

        return $this->actingAs($user)->get('/dashboard/next?'.http_build_query($query))->json();
    }

    public function test_an_active_featured_listing_is_shown_first(): void
    {
        $user = User::factory()->create();

        $next = $this->next($user);

        $this->assertSame('featured', $next['source']);
        $this->assertSame('Over-the-Rhine Coffee House', $next['business_name']);
    }

    public function test_an_expired_or_inactive_listing_is_not_shown(): void
    {
        // The seeded pilot listing is active, so it must be retired first for
        // the rule to fall through to the seed actions.
        FeaturedListing::activeNow()->first()->update(['status' => 'inactive']);

        FeaturedListing::create([
            'business_name' => 'Closed Shop',
            'neighborhood' => 'Clifton',
            'action_text' => 'Expired featured action',
            'proof_type' => 'note',
            'start_date' => now()->subDays(30)->toDateString(),
            'end_date' => now()->subDays(23)->toDateString(),
            'status' => 'active',
        ]);

        FeaturedListing::create([
            'business_name' => 'Draft Shop',
            'neighborhood' => 'Clifton',
            'action_text' => 'Draft featured action',
            'proof_type' => 'note',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => 'draft',
        ]);

        $next = $this->next(User::factory()->create());

        $this->assertSame('action', $next['source']);
        $this->assertSame(1, $next['id']);
    }

    public function test_neighborhood_and_goal_match_return_the_first_uncompleted_match(): void
    {
        $user = User::factory()->create();

        $next = $this->next($user, 'Hyde Park', 'make');

        $this->assertSame('action', $next['source']);
        $this->assertSame(3, $next['id']);

        // Action 3 is now done, so nothing matches "Hyde Park + make" and the
        // rule falls back to the first uncompleted action.
        UserAction::create([
            'user_id' => $user->id,
            'action_id' => 3,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->assertSame(1, $this->next($user, 'Hyde Park', 'make')['id']);
    }

    public function test_no_match_falls_back_to_the_first_uncompleted_action(): void
    {
        $user = User::factory()->create();

        UserAction::create([
            'user_id' => $user->id,
            'action_id' => 1,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // "Somewhere That Does Not Exist" matches no action; the rule falls
        // back to the first uncompleted action, which is now ID 2.
        $next = $this->next($user, 'Somewhere That Does Not Exist');

        $this->assertSame('action', $next['source']);
        $this->assertSame(2, $next['id']);
    }

    public function test_when_everything_is_done_the_app_shows_action_id_1(): void
    {
        $user = User::factory()->create();

        $listing = FeaturedListing::activeNow()->first();

        UserAction::create([
            'user_id' => $user->id,
            'featured_listing_id' => $listing->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        for ($id = 1; $id <= 10; $id++) {
            UserAction::create([
                'user_id' => $user->id,
                'action_id' => $id,
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        }

        $next = $this->next($user);

        $this->assertSame(1, $next['id']);
    }

    public function test_pack_actions_stay_locked_until_the_promo_code_is_redeemed(): void
    {
        $user = User::factory()->create();

        UserAction::create([
            'user_id' => $user->id,
            'featured_listing_id' => FeaturedListing::activeNow()->first()->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        for ($id = 1; $id <= 10; $id++) {
            UserAction::create([
                'user_id' => $user->id,
                'action_id' => $id,
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        }

        // Nothing left in the public seed: the rule sends the user back to ID 1.
        $this->assertSame(1, $this->next($user)['id']);

        $this->actingAs($user)->post('/settings/unlock', ['promo_code' => 'CINCINNATI30'])
            ->assertRedirect('/settings');

        $this->assertTrue($user->fresh()->promo_unlocked);
        $this->assertSame(11, $this->next($user)['id']);
    }

    public function test_an_invalid_promo_code_unlocks_nothing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/settings/unlock', ['promo_code' => 'NOTACODE'])
            ->assertRedirect('/settings');

        $this->assertFalse($user->fresh()->promo_unlocked);
    }
}
