<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Member;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    private function actingTeamMember(string $plan = 'free_demo'): Team
    {
        $this->seed(DatabaseSeeder::class);

        $team = Team::where('name', 'AcmeOps')->firstOrFail();
        $team->update(['plan' => $plan]);

        $user = User::create(['workos_id' => 'user_audit', 'email' => 'ada@example.com', 'name' => 'Ada']);
        Member::create(['workos_user_id' => $user->id, 'email' => 'ada@example.com', 'team_id' => $team->id, 'role' => 'member']);

        $this->actingAs($user);

        return $team;
    }

    public function test_audit_page_lists_events_with_reasons_and_timestamps(): void
    {
        $this->actingTeamMember();

        $response = $this->get('/audit');

        $response->assertStatus(200);
        $response->assertSee('Audit trail — AcmeOps');
        $response->assertSee('action.created');
        $response->assertSee('action.executed');
        $response->assertSee('Effect applied');
    }

    public function test_audit_api_returns_json_for_the_current_team_only(): void
    {
        $team = $this->actingTeamMember();

        $other = Team::create(['name' => 'Other Co', 'plan' => 'free_demo']);
        AuditEvent::create([
            'team_id' => $other->id,
            'action_id' => null,
            'event_type' => 'action.created',
            'status_before' => null,
            'status_after' => 'proposed',
            'reason' => 'another team event',
        ]);

        $events = $this->get('/undo-ledger/audit')->assertStatus(200)->json('events');

        $this->assertNotEmpty($events);
        foreach ($events as $event) {
            $this->assertNotEquals('another team event', $event['reason']);
            $this->assertContains($event['event_type'], [
                'action.created', 'action.executed', 'action.undone',
                'action.undo_blocked', 'action.updated', 'action.deleted',
            ]);
            $this->assertNotNull($event['created_at']);
        }
    }

    public function test_audit_filters_by_status_reversibility_and_date_range(): void
    {
        $this->actingTeamMember();

        $executed = $this->get('/undo-ledger/audit?status=executed')->json('events');
        foreach ($executed as $event) {
            $this->assertSame('executed', $event['status_after']);
        }
        $this->assertNotEmpty($executed);

        $irreversible = $this->get('/undo-ledger/audit?reversible=no')->json('events');
        $this->assertNotEmpty($irreversible);
        foreach ($irreversible as $event) {
            $this->assertContains($event['event_type'], ['action.created', 'action.executed']);
        }

        $future = $this->get('/undo-ledger/audit?from='.now()->addDay()->toDateString())->json('events');
        $this->assertSame([], $future);
    }

    public function test_csv_export_is_paid_only_and_contains_header_and_rows(): void
    {
        $team = $this->actingTeamMember('free_demo');

        $this->get('/undo-ledger/audit/export')->assertStatus(403);

        $team->update(['plan' => 'paid_pilot']);

        $response = $this->get('/undo-ledger/audit/export');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->getContent();
        $this->assertStringContainsString('id,action_id,event_type,user,status_before,status_after,reason,created_at', $csv);
        $this->assertGreaterThan(1, count(explode("\n", trim($csv))));

        // The export itself is recorded in the trail.
        $this->assertSame(1, AuditEvent::query()->where('event_type', 'export')->count());
    }

    public function test_a_member_without_a_team_gets_a_workspace_with_the_sample_actions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::create(['workos_id' => 'user_new', 'email' => 'new@example.com', 'name' => 'New User']);
        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee("New User's workspace");

        $team = Team::where('name', "New User's workspace")->firstOrFail();
        $this->assertSame(3, $team->actions()->count());
        $this->assertSame(2, $team->actions()->where('reversible', true)->count());
        $this->assertSame(1, $team->actions()->where('reversible', false)->count());
    }
}
