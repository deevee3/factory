<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\AuditEvent;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiKeyTest extends TestCase
{
    use RefreshDatabase;

    private function team(): Team
    {
        $user = User::factory()->create(['workos_id' => 'user_api']);
        $team = Team::forUser($user);

        return $team;
    }

    /**
     * Generate a key and return the raw value the page shows once.
     */
    private function rawKey(Team $team): string
    {
        $this->actingAs($team->user)->post('/api-keys');

        return (string) session('new_api_key');
    }

    public function test_generating_a_key_stores_only_a_hash_and_shows_the_key_once(): void
    {
        $team = $this->team();
        $raw = $this->rawKey($team);

        $key = ApiKey::latest('id')->first();

        $this->assertSame(64, strlen($key->key_hash));
        $this->assertStringStartsWith('sg_', $raw);
        $this->assertSame(hash('sha256', $raw), $key->key_hash);
        $this->assertStringStartsWith('sg_', $key->key_prefix);

        // Only the prefix is listed on the page afterwards, never the whole key.
        // The raw key is shown once, immediately after generation...
        $page = $this->actingAs($team->user)->get('/api-keys');
        $page->assertSee($raw);
        $page->assertSee('copy it now');

        // ...and never again: the list only carries the prefix.
        $again = $this->actingAs($team->user)->get('/api-keys');
        $again->assertSee($key->key_prefix);
        $again->assertDontSee($raw);
    }

    public function test_an_agent_can_submit_a_spend_request_with_a_valid_key(): void
    {
        $team = $this->team();
        $raw = $this->rawKey($team);

        $response = $this->postJson('/api/spend-requests', [
            'amount' => 50,
            'merchant' => 'GitHub Copilot',
            'merchant_category' => 'software',
            'purpose' => 'agent tooling',
            'card_id' => 'AGENT-001',
        ], ['Authorization' => 'Bearer '.$raw]);

        $response->assertOk();
        $response->assertJsonStructure(['decision', 'score', 'approved_amount', 'receipt_id', 'fraud_flag_id', 'remaining_budget']);
        $response->assertJson(['decision' => 'approve', 'score' => 0, 'approved_amount' => 50.0, 'fraud_flag_id' => null]);

        $body = $response->json();
        $this->assertNotNull($body['receipt_id']);
        $this->assertEquals(450.0, $body['remaining_budget']);
    }

    public function test_a_suspicious_api_request_is_denied_and_returns_the_flag_id(): void
    {
        $team = $this->team();
        $raw = $this->rawKey($team);

        $response = $this->postJson('/api/spend-requests', [
            'amount' => 100,
            'merchant' => 'GiftCardShop',
            'merchant_category' => 'gift cards',
            'card_id' => 'AGENT-001',
        ], ['Authorization' => 'Bearer '.$raw]);

        $response->assertOk();
        $response->assertJson(['decision' => 'deny', 'score' => 120, 'approved_amount' => 0.0, 'remaining_budget' => 500.0]);
        $this->assertNotNull($response->json()['fraud_flag_id']);
    }

    public function test_a_request_without_or_with_an_invalid_key_is_401_and_is_recorded(): void
    {
        $team = $this->team();

        $this->postJson('/api/spend-requests', ['amount' => 10, 'merchant' => 'AWS', 'merchant_category' => 'cloud', 'card_id' => 'AGENT-001'])
            ->assertStatus(401)
            ->assertJson(['error' => 'Missing API key. Send Authorization: Bearer <key>.']);

        $this->postJson('/api/spend-requests', ['amount' => 10, 'merchant' => 'AWS', 'merchant_category' => 'cloud', 'card_id' => 'AGENT-001'], ['Authorization' => 'Bearer sg_not_a_real_key'])
            ->assertStatus(401)
            ->assertJson(['error' => 'Invalid API key. Generate a key on the API keys page.']);

        $this->assertSame(0, $team->requests()->count());
        $this->assertSame(2, AuditEvent::where('action', 'like', '%api_request_rejected%')->count());
    }

    public function test_a_revoked_key_stops_working(): void
    {
        $team = $this->team();
        $raw = $this->rawKey($team);
        $key = ApiKey::latest('id')->first();

        $this->actingAs($team->user)->post('/api-keys/'.$key->id.'/revoke');

        $this->postJson('/api/spend-requests', ['amount' => 10, 'merchant' => 'AWS', 'merchant_category' => 'cloud', 'card_id' => 'AGENT-001'], ['Authorization' => 'Bearer '.$raw])
            ->assertStatus(401);

        $this->assertTrue($key->fresh()->revoked_at !== null);
    }

    public function test_the_api_enforces_the_plan_spend_limit_with_403(): void
    {
        $team = $this->team(); // Free plan: $1,000 of agent spend per month
        $raw = $this->rawKey($team);

        $response = $this->postJson('/api/spend-requests', [
            'amount' => 1500,
            'merchant' => 'AWS',
            'merchant_category' => 'cloud',
            'card_id' => 'AGENT-001',
        ], ['Authorization' => 'Bearer '.$raw]);

        $response->assertStatus(403);
        $response->assertJson(['error' => 'Over the plan spend limit: $1,000 per month for the Free plan. Upgrade the plan to spend more.']);

        $this->assertSame(0, $team->requests()->count());
        $this->assertSame(500.0, $team->cards()->first()->remaining_budget);
    }

    /**
     * The agent endpoint is key-authenticated, not session-authenticated, so it
     * must not require a browser CSRF token: a real POST from curl without a
     * session returns 419 if this exemption is missing.
     */
    public function test_the_api_route_is_exempt_from_browser_csrf_so_agents_can_post_to_it(): void
    {
        $apiRoute = Route::getRoutes()->getByName('api.spend-requests');
        $formRoute = Route::getRoutes()->getByName('requests.store');

        $this->assertContains(VerifyCsrfToken::class, $apiRoute->getAction()['excluded_middleware'] ?? []);
        $this->assertNotContains(VerifyCsrfToken::class, $formRoute->getAction()['excluded_middleware'] ?? []);
    }

    public function test_a_key_only_works_for_its_own_team(): void
    {
        $team = $this->team();
        $raw = $this->rawKey($team);

        $other = User::factory()->create(['workos_id' => 'user_api_other']);
        $otherTeam = Team::forUser($other);

        $this->postJson('/api/spend-requests', ['amount' => 20, 'merchant' => 'AWS', 'merchant_category' => 'cloud', 'card_id' => 'AGENT-001'], ['Authorization' => 'Bearer '.$raw])
            ->assertOk();

        $this->assertSame(1, $team->requests()->count());
        $this->assertSame(0, $otherTeam->requests()->count());
    }
}
