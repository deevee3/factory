<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Team;
use App\Models\User;
use App\Models\WebhookToken;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * POST /api/undo-ledger/actions is the agent intake endpoint: webhook token
 * auth, rate limited, and every accepted action lands in the team timeline
 * and the audit trail.
 */
class WebhookIntakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_valid_token_records_the_action_for_the_team(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/api/undo-ledger/actions', [
            'action_type' => 'draft_email',
            'intent' => 'Reply to customer',
            'target' => 'customer@example.com',
            'expected_effect' => 'Send email',
        ], ['Authorization' => 'Bearer demo-token']);

        $response->assertStatus(201);
        $this->assertSame('AcmeOps', $response->json('team'));
        $this->assertSame('draft_email', $response->json('action_type'));

        $team = Team::where('name', 'AcmeOps')->firstOrFail();
        $this->assertSame(4, $team->actions()->count());
        $this->assertSame(4, $team->auditEvents()->where('event_type', 'action.created')->count());
    }

    public function test_the_token_can_also_be_sent_in_the_body(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/api/undo-ledger/actions', [
            'token' => 'demo-token',
            'action_type' => 'schedule_meeting',
            'intent' => 'Add team sync',
            'target' => 'Team calendar',
            'expected_effect' => 'Add event',
        ]);

        $response->assertStatus(201);
        $this->assertSame('schedule_meeting', $response->json('action_type'));
    }

    public function test_a_missing_or_revoked_token_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);

        $missing = $this->post('/api/undo-ledger/actions', [
            'action_type' => 'draft_email',
            'intent' => 'Reply',
            'target' => 'inbox',
            'expected_effect' => 'Send email',
        ]);
        $missing->assertStatus(401);
        $missing->assertJson(['error' => 'A webhook token is required. Send it as Authorization: Bearer <token> or in the JSON body.']);

        $bad = $this->post('/api/undo-ledger/actions', [
            'token' => 'not-a-real-token',
            'action_type' => 'draft_email',
            'intent' => 'Reply',
            'target' => 'inbox',
            'expected_effect' => 'Send email',
        ]);
        $bad->assertStatus(401);

        $team = Team::where('name', 'AcmeOps')->firstOrFail();
        $this->assertSame(3, $team->actions()->count());
    }

    public function test_a_revoked_token_stops_working_immediately(): void
    {
        $this->seed(DatabaseSeeder::class);

        $team = Team::where('name', 'AcmeOps')->firstOrFail();
        $user = User::create(['workos_id' => 'user_acme_owner', 'email' => 'owner@example.com', 'name' => 'Owner']);
        Member::create(['workos_user_id' => $user->id, 'email' => 'owner@example.com', 'team_id' => $team->id, 'role' => 'owner']);
        $this->actingAs($user);

        $this->post('/webhook/tokens/revoke')->assertRedirect();

        $response = $this->post('/api/undo-ledger/actions', [
            'token' => 'demo-token',
            'action_type' => 'draft_email',
            'intent' => 'Reply',
            'target' => 'inbox',
            'expected_effect' => 'Send email',
        ]);

        $response->assertStatus(401);
        $this->assertSame('revoked', WebhookToken::where('team_id', $team->id)->where('token', 'demo-token')->firstOrFail()->status);
    }

    public function test_a_free_demo_team_cannot_use_webhook_intake(): void
    {
        $team = Team::create(['name' => 'Free Team', 'plan' => 'free_demo', 'webhook_token' => 'free-token']);
        WebhookToken::create(['team_id' => $team->id, 'token' => 'free-token', 'status' => 'active']);

        $response = $this->post('/api/undo-ledger/actions', [
            'token' => 'free-token',
            'action_type' => 'draft_email',
            'intent' => 'Reply',
            'target' => 'inbox',
            'expected_effect' => 'Send email',
        ]);

        $response->assertStatus(403);
        $response->assertJson(['error' => 'Webhook intake is a Team pilot feature. This team is on the free demo plan.']);
        $this->assertSame(0, $team->actions()->count());
    }

    public function test_missing_required_fields_are_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/api/undo-ledger/actions', [
            'token' => 'demo-token',
            'action_type' => 'draft_email',
        ]);

        $response->assertStatus(422);
    }

    public function test_the_intake_endpoint_is_rate_limited(): void
    {
        $this->seed(DatabaseSeeder::class);

        for ($i = 0; $i < 30; $i++) {
            $this->post('/api/undo-ledger/actions', [
                'token' => 'demo-token',
                'action_type' => 'draft_email',
                'intent' => 'Bulk reply '.$i,
                'target' => 'inbox',
                'expected_effect' => 'Send email',
            ])->assertStatus(201);
        }

        $this->post('/api/undo-ledger/actions', [
            'token' => 'demo-token',
            'action_type' => 'draft_email',
            'intent' => 'One too many',
            'target' => 'inbox',
            'expected_effect' => 'Send email',
        ])->assertStatus(429);
    }

    public function test_team_and_webhook_pages_render_with_the_endpoint_and_token(): void
    {
        $this->seed(DatabaseSeeder::class);

        $team = Team::where('name', 'AcmeOps')->firstOrFail();
        $user = User::create(['workos_id' => 'user_acme_page', 'email' => 'page@example.com', 'name' => 'Page']);
        Member::create(['workos_user_id' => $user->id, 'email' => 'page@example.com', 'team_id' => $team->id, 'role' => 'owner']);
        $this->actingAs($user);

        $teamPage = $this->get('/team')->assertStatus(200)->getContent();
        $this->assertStringContainsString('/api/undo-ledger/actions', $teamPage);

        $webhookPage = $this->get('/webhook')->assertStatus(200)->getContent();
        $this->assertStringContainsString('demo-token', $webhookPage);
        $this->assertStringContainsString('Generate token', $webhookPage);
    }
}
