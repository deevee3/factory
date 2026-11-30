<?php

namespace Tests\Feature;

use App\Models\Deliverable;
use App\Models\Incident;
use App\Models\User;
use Tests\Support\ReviewFixtures;
use Tests\TestCase;

class IncidentTest extends TestCase
{
    use ReviewFixtures;

    public function test_the_owner_reports_an_incident_and_the_incident_is_saved_in_the_database(): void
    {
        [, $reviewer] = $this->reviewerUser('Incident Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_incident_owner']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $response = $this->actingAs($owner)->post('/deliverables/'.$deliverable->id.'/incidents', [
            'description' => 'The vendor contract allowed unlimited downtime.',
            'severity' => 'high',
            'requested_fix' => 'Add a downtime cap.',
        ]);

        $incident = Incident::latest('id')->first();

        $response->assertRedirect(route('incidents.show', $incident));
        $this->assertSame('open', $incident->status);
        $this->assertSame($deliverable->id, $incident->deliverable_id);
        $this->assertSame($owner->id, $incident->user_id);
        $this->assertSame($reviewer->id, $incident->reviewer_id);
        $this->assertContains('incident_opened', $deliverable->events->pluck('event_type')->all());

        $this->actingAs($owner)->get('/deliverables/'.$deliverable->id)
            ->assertSee('Incident form opens and saves incident to database');
    }

    public function test_an_incident_on_someone_else_s_deliverable_is_refused(): void
    {
        [, $reviewer] = $this->reviewerUser('Other Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_real_owner']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $stranger = User::factory()->create(['workos_id' => 'user_workos_stranger2']);
        $before = Incident::count();

        $this->actingAs($stranger)->post('/deliverables/'.$deliverable->id.'/incidents', [
            'description' => 'nothing to do here',
            'severity' => 'low',
        ])->assertForbidden();

        $this->assertSame($before, Incident::count());
    }

    public function test_the_assigned_reviewer_resolves_the_incident_and_the_response_is_stored_in_history(): void
    {
        [$reviewerUser, $reviewer] = $this->reviewerUser('Response Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_owner7']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $incident = Incident::create([
            'deliverable_id' => $deliverable->id,
            'user_id' => $owner->id,
            'reviewer_id' => $reviewer->id,
            'description' => 'The payment went through but nothing was reviewed.',
            'severity' => 'medium',
            'status' => 'open',
        ]);

        $this->actingAs($reviewerUser)->post('/incidents/'.$incident->id.'/respond', [
            'response' => 'Reviewed it today: added the downtime cap to the contract.',
            'status' => 'resolved',
        ])->assertRedirect(route('incidents.show', $incident));

        $incident->refresh();
        $this->assertSame('resolved', $incident->status);
        $this->assertSame('Reviewed it today: added the downtime cap to the contract.', $incident->reviewer_response);
        $this->assertNotNull($incident->resolved_at);
        $this->assertCount(1, $incident->responses);
        $this->assertSame($reviewer->id, $incident->responses->first()->reviewer_id);
        $this->assertContains('incident_responded', $deliverable->events->pluck('event_type')->all());

        $this->actingAs($owner)->get(route('incidents.show', $incident))
            ->assertSee('Reviewed it today: added the downtime cap to the contract.');
    }

    public function test_a_user_who_is_not_a_reviewer_cannot_respond_to_an_incident(): void
    {
        [, $reviewer] = $this->reviewerUser('Locked Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_owner8']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $incident = Incident::create([
            'deliverable_id' => $deliverable->id,
            'user_id' => $owner->id,
            'reviewer_id' => $reviewer->id,
            'description' => 'Something broke.',
            'severity' => 'low',
            'status' => 'open',
        ]);

        $response = $this->actingAs($owner)->post('/incidents/'.$incident->id.'/respond', [
            'response' => 'I fixed it myself',
            'status' => 'resolved',
        ]);

        $response->assertRedirect(route('incidents.show', $incident));
        $this->assertStringContainsString('active reviewer can respond', session('error'));
        $this->assertSame('open', $incident->refresh()->status);
    }

    public function test_an_unpaid_ai_draft_reports_the_no_human_liability_rule(): void
    {
        $owner = User::factory()->create(['workos_id' => 'user_workos_ai_draft']);

        $deliverable = Deliverable::create([
            'user_id' => $owner->id,
            'title' => 'Assistant notes',
            'task_text' => 'Notes with no deliverable in them',
            'risk_level' => 'AI draft only',
            'status' => 'draft',
            'paid_status' => 'unpaid',
        ]);

        $this->actingAs($owner)->get(route('deliverables.show', $deliverable))
            ->assertSee('No human liability in this sample')
            ->assertSee('No human sign-off');

        $this->actingAs($owner)->get(route('incidents.create', $deliverable))
            ->assertSee('Incident form opens and saves incident to database');

        // Reporting is still possible on a free deliverable: it is saved.
        $this->actingAs($owner)->post('/deliverables/'.$deliverable->id.'/incidents', [
            'description' => 'The draft missed the termination clause.',
            'severity' => 'medium',
        ])->assertRedirect();

        $this->assertSame(1, Incident::where('deliverable_id', $deliverable->id)->count());
    }

    public function test_the_seeded_sample_incident_is_visible_with_the_named_response(): void
    {
        $seed = Incident::where('status', 'resolved')->first();

        $this->assertNotNull($seed);

        $this->actingAs($seed->reporter)->get(route('incidents.show', $seed))
            ->assertOk()
            ->assertSee('Maya Chen will review the issue and provide a fix.');
    }
}
