<?php

namespace Tests\Feature;

use App\Models\Deliverable;
use App\Models\Reviewer;
use App\Models\ReviewerAvailability;
use App\Models\Review;
use App\Models\User;
use Tests\Support\ReviewFixtures;
use Tests\TestCase;

class ReviewerTest extends TestCase
{
    use ReviewFixtures;

    protected function admin(): User
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_admin', 'email' => 'admin@example.com']);
        $user->ensureProfile()->update(['role' => 'admin']);

        return $user;
    }

    public function test_the_factory_admin_onboards_a_reviewer_and_assigns_a_deliverable_to_them(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/reviewers', [
            'name' => 'Jonah Patel',
            'role' => 'Compliance Reviewer',
            'email' => 'jonah@example.com',
            'max_deliverables' => 2,
            'active_hours' => 'Mon-Fri 10:00-16:00',
        ]);

        $response->assertRedirect('/reviewers');

        $reviewer = Reviewer::where('email', 'jonah@example.com')->first();
        $this->assertNotNull($reviewer);
        $this->assertTrue($reviewer->active);
        $this->assertSame(2, ReviewerAvailability::where('reviewer_id', $reviewer->id)->value('max_deliverables'));

        $deliverable = Deliverable::where('paid_status', 'paid')->first();

        $this->actingAs($admin)->post('/deliverables/'.$deliverable->id.'/assign', [
            'reviewer_id' => $reviewer->id,
        ])->assertRedirect(route('deliverables.show', $deliverable));

        $this->assertSame($reviewer->id, $deliverable->refresh()->assigned_reviewer_id);
        $this->assertContains('reviewer_assigned', $deliverable->events->pluck('event_type')->all());

        // A reviewer with an account can now work the queue.
        $this->actingAs($reviewer->user)->get('/queue')->assertOk()->assertSee($deliverable->title);
    }

    public function test_onboarding_creates_a_local_account_for_the_reviewer_when_none_exists(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/reviewers', [
            'name' => 'Ines Duarte',
            'role' => 'Operations Reviewer',
            'email' => 'ines@example.com',
            'max_deliverables' => 3,
            'active_hours' => 'Mon-Fri 09:00-17:00',
        ]);

        $reviewer = Reviewer::where('email', 'ines@example.com')->first();

        $this->assertNotNull($reviewer->user);
        $this->assertTrue($reviewer->user->isReviewer());
    }

    public function test_deactivating_a_reviewer_removes_them_from_the_queue(): void
    {
        $admin = $this->admin();
        [$reviewerUser, $reviewer] = $this->reviewerUser('Deactivate Me');
        $owner = User::factory()->create(['workos_id' => 'user_workos_deactivate']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        $this->actingAs($admin)->post('/reviewers/'.$reviewer->id.'/deactivate')->assertRedirect('/reviewers');
        $this->assertFalse($reviewer->refresh()->active);

        $response = $this->actingAs($reviewerUser)->get('/queue');
        $response->assertRedirect('/dashboard');
        $this->assertStringContainsString('named reviewers', session('error'));

        $this->actingAs($reviewerUser)
            ->post('/deliverables/'.$deliverable->id.'/sign-off', ['liability_statement' => 'still liable'])
            ->assertRedirect('/dashboard');
    }

    public function test_reactivating_a_reviewer_puts_them_back_in_the_queue(): void
    {
        $admin = $this->admin();
        [$reviewerUser, $reviewer] = $this->reviewerUser('Reactivated Reviewer');
        $reviewer->update(['active' => false]);

        $this->actingAs($admin)->post('/reviewers/'.$reviewer->id.'/activate')->assertRedirect('/reviewers');
        $this->assertTrue($reviewer->refresh()->active);
        $this->actingAs($reviewerUser)->get('/queue')->assertOk();
    }

    public function test_a_reviewer_profile_shows_availability_and_sign_off_history(): void
    {
        [, $reviewer] = $this->reviewerUser('History Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_history']);
        $deliverable = $this->paidDeliverable($owner, $reviewer);

        Review::create([
            'deliverable_id' => $deliverable->id,
            'reviewer_id' => $reviewer->id,
            'status' => 'signed_off',
            'liability_statement' => 'Sample human is accountable for this sample deliverable',
            'signed_at' => now(),
        ]);

        $response = $this->actingAs($owner)->get(route('reviewers.show', $reviewer));

        $response->assertOk();
        $response->assertSee('History Reviewer');
        $response->assertSee('Sign-off history');
        $response->assertSee('Sample human is accountable for this sample deliverable');
        $response->assertSee('Mon-Fri 09:00-17:00');
    }

    public function test_only_the_admin_can_open_reviewer_onboarding_and_the_audit_log(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_not_admin']);

        $this->actingAs($user)->get('/reviewers')->assertRedirect('/dashboard');
        $this->actingAs($user)->get('/admin/audit')->assertRedirect('/dashboard');
        $this->assertStringContainsString('factory admin', session('error'));
    }

    public function test_an_unpaid_deliverable_cannot_be_assigned_to_a_reviewer(): void
    {
        $admin = $this->admin();
        [, $reviewer] = $this->reviewerUser('Assign Reviewer');
        $owner = User::factory()->create(['workos_id' => 'user_workos_assign']);

        $deliverable = Deliverable::create([
            'user_id' => $owner->id,
            'title' => 'Unpaid contract',
            'task_text' => 'Review the vendor contract',
            'risk_level' => 'human accountable',
            'status' => 'draft',
            'paid_status' => 'unpaid',
        ]);

        $response = $this->actingAs($admin)->post('/deliverables/'.$deliverable->id.'/assign', ['reviewer_id' => $reviewer->id]);

        $response->assertRedirect(route('deliverables.show', $deliverable));
        $this->assertStringContainsString('paid', session('error'));
        $this->assertNull($deliverable->refresh()->assigned_reviewer_id);
    }
}
