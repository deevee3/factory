<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\AuditEvent;
use App\Models\Member;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

/*
 * The core UndoLedger journey: an agent action is recorded, executed,
 * undone when the rule allows it, and blocked (with a reason) when it does
 * not. Every step leaves an audit event.
 */
class UndoFlowTest extends TestCase
{
    use RefreshDatabase;

    private function ownerWithTeam(string $plan = 'free_demo'): Team
    {
        $user = User::create([
            'workos_id' => 'user_who_caution',
            'email' => 'caution@example.com',
            'name' => 'Caution First',
        ]);

        $team = Team::create(['name' => 'Caution Labs', 'plan' => $plan]);

        Member::create([
            'workos_user_id' => $user->id,
            'email' => 'caution@example.com',
            'team_id' => $team->id,
            'role' => 'owner',
        ]);

        Session::put('undo_ledger_team', $team->id);

        $this->actingAs($user);

        return $team;
    }

    public function test_landing_page_shows_the_undo_story_and_the_sample_action_button(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Let agents act. Keep the undo button in your hand.');
        $response->assertSee('Start sample action');
        $response->assertSee('draft_email');
    }

    public function test_guests_are_sent_to_sign_in_for_dashboard_and_billing(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/billing')->assertRedirect('/login');
        $this->get('/actions')->assertRedirect('/login');
        $this->get('/audit')->assertRedirect('/login');
    }

    public function test_dashboard_lists_actions_and_counters(): void
    {
        $this->seed(DatabaseSeeder::class);
        $team = Team::where('name', 'AcmeOps')->firstOrFail();

        $user = User::create(['workos_id' => 'user_acme', 'email' => 'ada@example.com', 'name' => 'Ada']);
        Member::create(['workos_user_id' => $user->id, 'email' => 'ada@example.com', 'team_id' => $team->id, 'role' => 'member']);
        Session::put('undo_ledger_team', $team->id);
        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Action timeline for AcmeOps');
        $response->assertSee('pending proposals');
        $response->assertSee('cannot be undone');
        $response->assertSee('draft_email');
    }

    public function test_recording_an_action_creates_it_and_redirects_to_its_detail_page(): void
    {
        $team = $this->ownerWithTeam();

        $response = $this->post('/undo-ledger/actions', [
            'action_type' => 'draft_email',
            'intent' => 'Reply to customer',
            'target' => 'customer@example.com',
            'expected_effect' => 'Send email',
        ]);

        $action = Action::where('team_id', $team->id)->firstOrFail();

        $response->assertRedirect(route('actions.show', $action->id));
        $this->assertSame('draft_email', $action->action_type);
        $this->assertSame('proposed', $action->status);
        $this->assertTrue($action->reversible);
        $this->assertCount(0, $action->effects);
        $this->assertSame('action.created', $action->auditEvents[0]->event_type);
    }

    public function test_a_reversible_action_is_undone_and_recorded_in_the_audit_trail(): void
    {
        $team = $this->ownerWithTeam();

        $this->post('/undo-ledger/actions', [
            'action_type' => 'schedule_meeting',
            'intent' => 'Add team sync',
            'target' => 'Team calendar',
            'expected_effect' => 'Add event',
        ])->assertRedirect();

        $action = Action::where('team_id', $team->id)->firstOrFail();
        $this->assertTrue($action->reversible);

        $this->post('/undo-ledger/actions/'.$action->id.'/execute')->assertRedirect();
        $this->post('/undo-ledger/actions/'.$action->id.'/undo')->assertRedirect();

        $action->refresh();

        $this->assertSame('undone', $action->status);
        $this->assertNotNull($action->undone_at);
        $this->assertSame('reverted', $action->effects[0]->state);

        $types = $action->auditEvents->pluck('event_type')->all();
        $this->assertSame(['action.created', 'action.executed', 'action.undone'], $types);
    }

    public function test_an_irreversible_action_cannot_be_undone_and_the_reason_is_recorded(): void
    {
        $team = $this->ownerWithTeam();

        $this->post('/undo-ledger/actions', [
            'action_type' => 'move_money',
            'intent' => 'Pay vendor',
            'target' => '$500 transfer',
            'expected_effect' => 'Transfer funds',
        ]);

        $action = Action::where('action_type', 'move_money')->firstOrFail();

        $this->assertFalse($action->reversible);
        $this->assertSame('irreversible: transfer already executed', $action->undo_reason);

        $this->post('/undo-ledger/actions/'.$action->id.'/execute')->assertRedirect();
        $this->post('/undo-ledger/actions/'.$action->id.'/undo')->assertRedirect();

        $action->refresh();

        $this->assertSame('executed', $action->status);
        $this->assertNull($action->undone_at);
        $this->assertSame('action.undo_blocked', $action->auditEvents->last()->event_type);
        $this->assertStringContainsString('irreversible: transfer already executed', $action->auditEvents->last()->reason);
    }

    public function test_an_action_type_with_no_rule_is_blocked_with_a_reason(): void
    {
        $team = $this->ownerWithTeam();

        $this->post('/undo-ledger/actions', [
            'action_type' => 'delete_customer',
            'intent' => 'Remove account',
            'target' => 'account 42',
            'expected_effect' => 'Close account',
        ])->assertRedirect();

        $action = Action::where('action_type', 'delete_customer')->firstOrFail();

        $this->assertFalse($action->reversible);
        $this->assertStringContainsString('no undo rule shipped', $action->undo_reason);

        $this->post('/undo-ledger/actions/'.$action->id.'/execute')->assertRedirect();
        $this->post('/undo-ledger/actions/'.$action->id.'/undo')->assertRedirect();

        $action->refresh();

        $this->assertSame('executed', $action->status);
        $this->assertTrue($action->auditEvents->contains('event_type', 'action.undo_blocked'));
    }

    public function test_confirm_page_shows_effect_preview_and_undo_reason(): void
    {
        $team = $this->ownerWithTeam();

        $action = Action::create([
            'team_id' => $team->id,
            'action_type' => 'move_money',
            'intent' => 'Pay vendor',
            'target' => '$500 transfer',
            'expected_effect' => 'Transfer funds',
            'status' => 'executed',
            'reversible' => false,
            'undo_reason' => 'irreversible: transfer already executed',
        ]);

        $response = $this->get('/actions/'.$action->id.'/confirm');

        $response->assertStatus(200);
        $response->assertSee('Effect preview');
        $response->assertSee('Undo reason');
        $response->assertSee('irreversible: transfer already executed');
    }

    public function test_only_proposed_actions_can_be_edited(): void
    {
        $team = $this->ownerWithTeam();

        $proposed = Action::create([
            'team_id' => $team->id,
            'action_type' => 'draft_email',
            'intent' => 'Draft reply',
            'target' => 'customer@example.com',
            'expected_effect' => 'Send email',
            'status' => 'proposed',
            'reversible' => true,
        ]);

        $executed = Action::create([
            'team_id' => $team->id,
            'action_type' => 'draft_email',
            'intent' => 'Already sent',
            'target' => 'customer@example.com',
            'expected_effect' => 'Send email',
            'status' => 'executed',
            'reversible' => true,
        ]);

        $this->put('/actions/'.$proposed->id, [
            'intent' => 'Reply to customer about the invoice',
            'target' => 'customer@example.com',
            'expected_effect' => 'Send email',
        ])->assertRedirect();

        $this->assertSame('Reply to customer about the invoice', $proposed->refresh()->intent);

        $this->put('/actions/'.$executed->id, [
            'intent' => 'Rewrite history',
            'target' => 'customer@example.com',
            'expected_effect' => 'Send email',
        ])->assertRedirect();

        $this->assertSame('Already sent', $executed->refresh()->intent);
    }

    public function test_timeline_filters_by_status_and_reversibility(): void
    {
        $team = $this->ownerWithTeam('paid_pilot');

        Action::create(['team_id' => $team->id, 'action_type' => 'draft_email', 'intent' => 'Reversible one', 'target' => 'inbox', 'expected_effect' => 'Send email', 'status' => 'executed', 'reversible' => true]);
        Action::create(['team_id' => $team->id, 'action_type' => 'move_money', 'intent' => 'Irreversible one', 'target' => '$500 transfer', 'expected_effect' => 'Transfer funds', 'status' => 'executed', 'reversible' => false]);

        $reversible = $this->get('/actions?reversible=yes')->assertStatus(200)->getContent();
        $this->assertStringContainsString('Reversible one', $reversible);
        $this->assertStringNotContainsString('Irreversible one', $reversible);

        $undone = $this->get('/actions?status=undone')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('Reversible one', $undone);
    }

    public function test_deleting_an_action_removes_its_audit_events(): void
    {
        $team = $this->ownerWithTeam();

        $action = Action::create([
            'team_id' => $team->id,
            'action_type' => 'draft_email',
            'intent' => 'Temporary note',
            'target' => 'inbox',
            'expected_effect' => 'Send email',
            'status' => 'proposed',
            'reversible' => true,
        ]);

        $this->delete('/undo-ledger/actions/'.$action->id.'/delete')->assertRedirect();

        $this->assertSame(0, Action::count());
        // The delete event itself stays in the trail; the action's own rows are gone.
        $this->assertSame(1, AuditEvent::count());
        $this->assertSame('action.deleted', AuditEvent::first()->event_type);
    }
}
