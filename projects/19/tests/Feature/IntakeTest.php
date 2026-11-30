<?php

namespace Tests\Feature;

use App\Models\Deliverable;
use App\Models\User;
use Tests\Support\ReviewFixtures;
use Tests\TestCase;

class IntakeTest extends TestCase
{
    use ReviewFixtures;

    public function test_intake_stores_the_deliverable_classified_by_the_rule_table(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_intake']);

        $response = $this->actingAs($user)->post('/deliverables', [
            'title' => 'Vendor contract for the data center outage plan',
            'task_text' => 'Review the vendor contract before we sign it',
            'draft_text' => 'Draft written by the assistant.',
            'deadline' => '2026-12-15',
            'risk_level' => 'human accountable',
            'contact_email' => $user->email,
        ]);

        $deliverable = Deliverable::latest('id')->first();

        $response->assertRedirect(route('deliverables.show', $deliverable));
        $this->assertSame('Vendor contract draft', $deliverable->deliverable_type);
        $this->assertSame('human accountable', $deliverable->risk_level);
        $this->assertSame('draft', $deliverable->status);
        $this->assertSame('unpaid', $deliverable->paid_status);
        $this->assertSame($user->id, $deliverable->user_id);

        $this->assertContains('created', $deliverable->events->pluck('event_type')->all());
    }

    public function test_a_scan_summary_task_is_classified_by_the_scan_keyword_rule(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_scan']);

        $this->actingAs($user)->post('/deliverables', [
            'title' => 'Network scan summary',
            'task_text' => 'Look at the attached material',
            'draft_text' => 'Vulnerability scan results for the gateway.',
            'risk_level' => 'human review',
        ]);

        $this->assertSame('Medical scan summary', Deliverable::latest('id')->first()->deliverable_type);
    }

    public function test_text_matching_no_keyword_uses_the_default_rule_from_the_table(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_draft']);

        $this->actingAs($user)->post('/deliverables', [
            'title' => 'Assistant-written notes',
            'task_text' => 'Summarise what the assistant said about the meeting',
            'draft_text' => 'Notes from the assistant.',
            'risk_level' => 'AI draft only',
        ]);

        // PRD rule row: keyword "anything else" -> "Vendor contract draft".
        $this->assertSame('Vendor contract draft', Deliverable::latest('id')->first()->deliverable_type);
    }

    public function test_intake_requires_a_title_and_task_text(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_invalid']);
        $before = Deliverable::count();

        $response = $this->actingAs($user)->post('/deliverables', [
            'title' => '',
            'task_text' => '',
        ]);

        $response->assertRedirect('/deliverables/create');
        $response->assertSessionHasErrors(['title', 'task_text']);
        $this->assertSame($before, Deliverable::count());
    }

    public function test_a_user_only_sees_their_own_deliverables_on_the_dashboard(): void
    {
        [, $reviewer] = $this->reviewerUser('Queue Reviewer');
        $other = User::factory()->create(['workos_id' => 'user_workos_other']);
        $deliverable = $this->paidDeliverable($other, $reviewer);

        $response = $this->actingAs($other)->get('/dashboard');
        $response->assertOk();
        $response->assertSee($deliverable->title);

        $stranger = User::factory()->create(['workos_id' => 'user_workos_stranger']);
        $this->actingAs($stranger)->get('/deliverables/'.$deliverable->id)->assertForbidden();
    }
}
