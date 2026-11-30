<?php

namespace Tests\Support;

use App\Models\Deliverable;
use App\Models\Reviewer;
use App\Models\ReviewerAvailability;
use App\Models\Review;
use App\Models\User;
use Tests\TestCase;

/**
 * Shared fixtures: the PRD calls for a working app on day one, so the
 * migrations seed a sample deliverable, reviewer, and rules. These helpers add
 * the users a test needs on top of that seed.
 */
trait ReviewFixtures
{
    protected function reviewerUser(string $name, bool $active = true, int $capacity = 3): array
    {
        $user = User::factory()->create(['name' => $name, 'email' => strtolower(str($name)->replace(' ', '.')).'@example.com']);

        $reviewer = Reviewer::create([
            'user_id' => $user->id,
            'name' => $name,
            'role' => 'Operations Reviewer',
            'email' => $user->email,
            'active' => $active,
        ]);

        ReviewerAvailability::create([
            'reviewer_id' => $reviewer->id,
            'max_deliverables' => $capacity,
            'active_hours' => 'Mon-Fri 09:00-17:00',
        ]);

        $user->ensureProfile()->update(['role' => 'reviewer']);

        return [$user, $reviewer];
    }

    protected function paidDeliverable(User $owner, Reviewer $reviewer): Deliverable
    {
        $deliverable = Deliverable::create([
            'user_id' => $owner->id,
            'title' => 'Vendor contract for the data center outage plan',
            'deliverable_type' => 'Contract',
            'task_text' => 'Review the vendor contract before signing',
            'risk_level' => 'human accountable',
            'draft_text' => 'Draft contract supplied by the assistant.',
            'contact_email' => $owner->email,
            'paid_status' => 'paid',
            'status' => 'awaiting_review',
            'assigned_reviewer_id' => $reviewer->id,
        ]);

        Review::create([
            'deliverable_id' => $deliverable->id,
            'reviewer_id' => $reviewer->id,
            'status' => 'reviewed',
            'notes' => 'Read the whole draft.',
        ]);

        return $deliverable;
    }
}
