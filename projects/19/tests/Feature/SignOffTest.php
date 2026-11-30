<?php

namespace Tests\Feature;

use App\Models\Deliverable;
use App\Models\Review;
use App\Models\User;
use Tests\Support\ReviewFixtures;
use Tests\TestCase;

class SignOffTest extends TestCase
{
    use ReviewFixtures;

    public function test_an_assigned_active_reviewer_signs_off_and_the_name_shows_up_everywhere(): void
    {
        [$reviewerUser, $reviewer] = $this->reviewerUser('Nadia Okafor');
        $owner = User::factory()->create(['workos_id' => 'user_workos_owner']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $response = $this->actingAs($reviewerUser)->post('/deliverables/'.$deliverable->id.'/sign-off', [
            'liability_statement' => 'Sample human is accountable for this sample deliverable',
        ]);

        $response->assertRedirect(route('deliverables.show', $deliverable));
        $this->assertSame('signed_off', $deliverable->refresh()->status);

        $signOff = $deliverable->signOff();
        $this->assertNotNull($signOff);
        $this->assertSame('Sample human is accountable for this sample deliverable', $signOff->liability_statement);
        $this->assertSame($reviewer->id, $signOff->reviewer_id);
        $this->assertNotNull($signOff->signed_at);

        $this->assertContains('signed_off', $deliverable->events->pluck('event_type')->all());

        // The promise the landing page makes: a named human, named statement.
        $this->actingAs($owner)->get(route('deliverables.show', $deliverable))
            ->assertSee('Nadia Okafor')
            ->assertSee('Sample human is accountable for this sample deliverable');

        $this->get('/')->assertSee('Nadia Okafor');
    }

    public function test_a_reviewer_records_review_notes_before_signing_off(): void
    {
        [$reviewerUser, $reviewer] = $this->reviewerUser('Notes Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_notes_owner']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $this->actingAs($reviewerUser)->get('/queue')->assertOk()->assertSee($deliverable->title);

        $this->actingAs($reviewerUser)->post('/deliverables/'.$deliverable->id.'/review', [
            'notes' => 'Read the draft end to end.',
        ])->assertRedirect(route('deliverables.show', $deliverable));

        $this->assertSame('reviewed', $deliverable->refresh()->status);
        $this->assertSame('Read the draft end to end.', Review::where('deliverable_id', $deliverable->id)->first()->notes);
    }

    public function test_an_unpaid_deliverable_cannot_be_signed_off(): void
    {
        [$reviewerUser, $reviewer] = $this->reviewerUser('Early Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_unpaid']);

        $deliverable = Deliverable::create([
            'user_id' => $owner->id,
            'title' => 'Vendor contract, unpaid',
            'task_text' => 'Review the vendor contract before signing',
            'risk_level' => 'human accountable',
            'status' => 'draft',
            'paid_status' => 'unpaid',
            'assigned_reviewer_id' => $reviewer->id,
        ]);

        $response = $this->actingAs($reviewerUser)
            ->post('/deliverables/'.$deliverable->id.'/sign-off', ['liability_statement' => 'I am accountable']);

        $response->assertRedirect(route('deliverables.show', $deliverable));
        $this->assertStringContainsString('only available for a paid deliverable', session('error'));

        $this->assertSame('draft', $deliverable->refresh()->status);
        $this->assertNull($deliverable->signOff());
    }

    public function test_a_user_who_is_not_the_assigned_reviewer_cannot_sign_off(): void
    {
        [$reviewerUser, $reviewer] = $this->reviewerUser('Assigned Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_owner3']);
        $owner->ensureProfile()->update(['role' => 'paying']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $response = $this->actingAs($owner)
            ->post('/deliverables/'.$deliverable->id.'/sign-off', ['liability_statement' => 'I am accountable']);

        $response->assertRedirect('/dashboard');
        $this->assertStringContainsString('reviewer', session('error'));
        $this->assertNull($deliverable->refresh()->signOff());
    }

    public function test_a_deactivated_reviewer_cannot_sign_off_or_open_the_queue(): void
    {
        [$reviewerUser, $reviewer] = $this->reviewerUser('Retired Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_owner4']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $reviewer->update(['active' => false]);

        $response = $this->actingAs($reviewerUser)
            ->post('/deliverables/'.$deliverable->id.'/sign-off', ['liability_statement' => 'I am accountable']);

        $response->assertRedirect('/dashboard');
        $this->assertNull($deliverable->refresh()->signOff());
    }

    public function test_a_guest_cannot_sign_off(): void
    {
        [, $reviewer] = $this->reviewerUser('Guest Gate Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_owner5']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $this->post('/deliverables/'.$deliverable->id.'/sign-off', ['liability_statement' => 'x'])
            ->assertRedirect('/login');
    }

    public function test_a_signed_in_user_who_is_not_a_reviewer_cannot_open_the_queue(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_not_reviewer']);
        $user->ensureProfile()->update(['role' => 'paying']);

        $this->actingAs($user)->get('/queue')->assertRedirect('/dashboard');
        $this->assertNotNull(session('error'));
    }

    public function test_the_factory_admin_sees_every_unsigned_deliverable_in_the_queue(): void
    {
        $admin = User::factory()->create(['workos_id' => 'user_workos_queue_admin']);
        $admin->ensureProfile()->update(['role' => 'admin']);

        [, $reviewer] = $this->reviewerUser('Queue Assigned Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_queue_owner']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $this->actingAs($admin)->get('/queue')->assertOk()->assertSee($deliverable->title);
    }
}
