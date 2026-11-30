<?php

namespace Tests\Feature;

use App\Models\AccessGrant;
use App\Models\AskRequest;
use App\Models\PlanSubscription;
use App\Models\User;
use Tests\TestCase;

class AskTest extends TestCase
{
    private function ask(string $city, string $occasion, string $band, string $vibe, string $diet): array
    {
        return [
            'city' => $city,
            'occasion' => $occasion,
            'budget_band' => $band,
            'vibe' => $vibe,
            'dietary_need' => $diet,
            'time_available' => '60–90 min',
        ];
    }

    public function test_an_ask_without_access_is_saved_as_a_draft_and_sent_to_billing_with_the_retry_reason(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_free',
            'email' => 'free@example.com',
            'name' => 'Free user',
        ]);

        $response = $this->actingAs($user)->post('/asks', $this->ask('Cincinnati', 'Dinner', '$25–50', 'Casual', 'None'));

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error', 'Your ask was saved as a draft. Submitting an ask needs a $5 pick credit or an active unlimited plan — unlock asks at Billing, then submit again.');

        $ask = AskRequest::first();
        $this->assertNotNull($ask);
        $this->assertSame('draft', $ask->status);
        $this->assertNull($ask->answered_at);
    }

    public function test_a_one_time_pick_credit_unlocks_exactly_one_ask(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_single',
            'email' => 'single@example.com',
            'name' => 'Single pick',
        ]);
        AccessGrant::create(['user_id' => $user->id, 'grant_type' => 'single', 'amount' => 500, 'status' => 'active']);

        $this->actingAs($user)->post('/asks', $this->ask('Cincinnati', 'Dinner', '$25–50', 'Casual', 'None'))
            ->assertRedirect();

        $this->assertSame('pending', AskRequest::first()->status);

        // The credit is consumed by the first ask; the second one is a draft again.
        $this->actingAs($user)->post('/asks', $this->ask('Cincinnati', 'Brunch', '$25–50', 'Casual', 'None'))
            ->assertRedirect('/billing');

        $this->assertSame('draft', AskRequest::orderBy('id', 'desc')->first()->status);
        $this->assertSame('spent', AccessGrant::where('user_id', $user->id)->first()->status);
    }

    public function test_an_active_unlimited_subscription_unlocks_as_many_asks_as_wanted(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_unlimited',
            'email' => 'unlimited@example.com',
            'name' => 'Subscribed user',
        ]);
        PlanSubscription::create([
            'user_id' => $user->id,
            'plan' => 'unlimited',
            'stripe_subscription_id' => 'sub_test_unlimited',
            'status' => 'active',
        ]);
        AccessGrant::create(['user_id' => $user->id, 'grant_type' => 'unlimited', 'amount' => 1500, 'status' => 'active']);

        foreach (['Dinner', 'Brunch', 'Gift shopping'] as $occasion) {
            $this->actingAs($user)->post('/asks', $this->ask('Cincinnati', $occasion, '$25–50', 'Casual', 'None'));
        }

        $this->assertSame(3, AskRequest::count());
        $this->assertSame('pending', AskRequest::orderBy('id', 'desc')->first()->status);
        $this->assertSame('active', $user->accessGrants()->first()->status);
    }

    public function test_the_dashboard_offers_the_ask_and_reports_access_status(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_dash',
            'email' => 'dash@example.com',
            'name' => 'Dasha',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Ask for a pick');
        $response->assertSee('asks locked');
        $response->assertSee('no plan yet');
        $response->assertSee('Sample picks (free tier)');
    }

    public function test_the_request_detail_page_shows_the_ask_and_the_deterministic_suggestion(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_detail',
            'email' => 'detail@example.com',
            'name' => 'Devon',
        ]);
        AccessGrant::create(['user_id' => $user->id, 'grant_type' => 'single', 'amount' => 500, 'status' => 'active']);

        $this->actingAs($user)->post('/asks', $this->ask('Cincinnati', 'Dinner', '$25–50', 'Casual', 'None'));

        $ask = AskRequest::first();
        $response = $this->actingAs($user)->get('/asks/'.$ask->id);

        $response->assertOk();
        $response->assertSee('Cincinnati');
        $response->assertSee('The Old Market');
        $response->assertSee('Rate this pick');
    }

    public function test_another_user_cannot_open_someone_elses_request(): void
    {
        $owner = User::create(['workos_user_id' => 'workos_owner', 'email' => 'owner@example.com', 'name' => 'Owner']);
        $other = User::create(['workos_user_id' => 'workos_other', 'email' => 'other@example.com', 'name' => 'Other']);
        AccessGrant::create(['user_id' => $owner->id, 'grant_type' => 'single', 'amount' => 500, 'status' => 'active']);

        $this->actingAs($owner)->post('/asks', $this->ask('Cincinnati', 'Dinner', '$25–50', 'Casual', 'None'));

        $this->actingAs($other)->get('/asks/'.AskRequest::first()->id)->assertForbidden();
    }

    public function test_rating_a_pick_stores_the_rating_and_moves_the_request_to_rated(): void
    {
        $user = User::create(['workos_user_id' => 'workos_rater', 'email' => 'rater@example.com', 'name' => 'Rater']);
        AccessGrant::create(['user_id' => $user->id, 'grant_type' => 'single', 'amount' => 500, 'status' => 'active']);

        $this->actingAs($user)->post('/asks', $this->ask('Cincinnati', 'Dinner', '$25–50', 'Casual', 'None'));
        $ask = AskRequest::first();

        $this->actingAs($user)->post('/asks/'.$ask->id.'/rate', [
            'rating' => 'yes',
            'comment' => 'Right call, quiet enough to talk.',
        ])->assertRedirect('/asks/'.$ask->id);

        $ask->refresh();
        $this->assertSame('rated', $ask->status);
        $this->assertSame('yes', $ask->ratings->first()->rating);
        $this->assertSame('Right call, quiet enough to talk.', $ask->ratings->first()->comment);
    }

    public function test_the_history_page_filters_by_status_city_and_rating(): void
    {
        $user = User::create(['workos_user_id' => 'workos_hist', 'email' => 'hist@example.com', 'name' => 'Hist']);
        AccessGrant::create(['user_id' => $user->id, 'grant_type' => 'unlimited', 'amount' => 1500, 'status' => 'active']);

        $this->actingAs($user)->post('/asks', $this->ask('Cincinnati', 'Dinner', '$25–50', 'Casual', 'None'));
        $this->actingAs($user)->post('/asks', $this->ask('Detroit', 'Brunch', '$10–25', 'Lively', 'Vegetarian'));

        $all = $this->actingAs($user)->get('/history');
        $all->assertOk();
        $all->assertSee('Cincinnati');
        $all->assertSee('Detroit');

        $filtered = $this->actingAs($user)->get('/history?status=pending&city=Detroit');
        $filtered->assertOk();
        $filtered->assertSee('Detroit');

        $empty = $this->actingAs($user)->get('/history?city=Columbus');
        $empty->assertOk();
        $empty->assertSee('Nothing matches that filter yet.');
    }
}
